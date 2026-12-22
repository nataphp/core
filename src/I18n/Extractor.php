<?php
/**
 * NataPHP Framework
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @since         NataPHP 3.13.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\I18n;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Finds the messages to translate in PHP files (`__()`, `__n()`, `__x()`,
 * `__d()`…) and Smarty templates (`{'…'|__}`, `{'…'|__n:'…':$n}`,
 * `{t msg='…'}`…), and writes them as a gettext template (.pot) or adds the
 * missing ones to a .po file.
 *
 * Only literal strings are found: `__($message)` cannot be, and is skipped.
 */
class Extractor {

/**
 * PHP functions: positions of domain, context, singular and plural.
 *
 * @var array<string, array{0: int|null, 1: int|null, 2: int, 3: int|null}>
 */
    const FUNCTIONS = [
        '__' => [null, null, 0, null],
        '__n' => [null, null, 0, 1],
        '__x' => [null, 0, 1, null],
        '__xn' => [null, 0, 1, 2],
        '__d' => [0, null, 1, null],
        '__dn' => [0, null, 1, 2],
        '__dx' => [0, 1, 2, null],
        '__dxn' => [0, 1, 2, 3],
        '__dc' => [0, null, 1, null],
        '__dcn' => [0, null, 1, 2],
        '__v' => [null, null, 0, null],
        '__vx' => [null, 0, 1, null],
        '__vd' => [0, null, 1, null],
        '__vdx' => [0, 1, 2, null],
        '__vdc' => [0, null, 1, null],
        '__vdcn' => [0, null, 1, 2],
    ];

/**
 * Smarty modifiers: positions (0 is the piped value) of domain, context,
 * singular and plural.
 *
 * @var array<string, array{0: int|null, 1: int|null, 2: int, 3: int|null}>
 */
    const MODIFIERS = [
        '__' => [null, null, 0, null],
        '__v' => [null, null, 0, null],
        '__n' => [null, null, 0, 1],
        '__x' => [null, 1, 0, null],
        '__d' => [1, null, 0, null],
        '__vd' => [1, null, 0, null],
        '__dx' => [1, 2, 0, null],
        '__xn' => [null, 0, 1, 2],
        '__dn' => [0, null, 1, 2],
        '__dxn' => [0, 1, 2, 3],
    ];

/**
 * Messages found, by domain and key ("context\x04id").
 *
 * @var array<string, array<string, array{id: string, plural: string|null, context: string|null, references: list<string>}>>
 */
    protected array $_messages = [];

/**
 * Root the references are relative to.
 *
 * @var string
 */
    protected string $_root;

/**
 * Constructor.
 *
 * @param string $root Folder the references (`src/X.php:12`) are relative to.
 */
    public function __construct(string $root = '') {
        $this->_root = rtrim(str_replace('\\', '/', $root), '/');
    }

/**
 * Scans files and folders (.php, .tpl).
 *
 * @param string|list<string> $paths Files or folders.
 * @return $this
 */
    public function scan(string|array $paths): static {
        foreach ((array)$paths as $path) {
            if (is_file($path)) {
                $this->scanFile($path);
                continue;
            }
            if (!is_dir($path)) {
                continue;
            }
            $files = [];
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file) {
                if (in_array($file->getExtension(), ['php', 'tpl'], true)) {
                    $files[] = $file->getPathname();
                }
            }
            sort($files);
            foreach ($files as $file) {
                $this->scanFile($file);
            }
        }
        return $this;
    }

/**
 * Scans one file.
 *
 * @param string $file File.
 * @return $this
 */
    public function scanFile(string $file): static {
        $code = (string)file_get_contents($file);
        $reference = $this->_reference($file);
        if (str_ends_with($file, '.tpl')) {
            $this->scanSmarty($code, $reference);
        } else {
            $this->scanPhp($code, $reference);
        }
        return $this;
    }

/**
 * Finds the messages of PHP code.
 *
 * @param string $code PHP code.
 * @param string $reference File name for the references.
 * @return $this
 */
    public function scanPhp(string $code, string $reference = ''): static {
        $tokens = array_values(array_filter(token_get_all($code), fn($token) => !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (!is_array($token) || $token[0] !== T_STRING || !isset(self::FUNCTIONS[$token[1]])) {
                continue;
            }
            $previous = $tokens[$i - 1] ?? null;
            if (is_array($previous) && in_array($previous[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true)) {
                continue;
            }
            if (($tokens[$i + 1] ?? null) !== '(') {
                continue;
            }
            $arguments = $this->_phpArguments($tokens, $i + 2);
            $this->_add(self::FUNCTIONS[$token[1]], $arguments, $reference . ':' . $token[2]);
        }
        return $this;
    }

/**
 * Finds the messages of a Smarty template.
 *
 * @param string $code Template.
 * @param string $reference File name for the references.
 * @return $this
 */
    public function scanSmarty(string $code, string $reference = ''): static {
        $string = '\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*"';
        $modifiers = implode('|', array_map('preg_quote', array_keys(self::MODIFIERS)));
        $pattern = '/(' . $string . ')\s*\|\s*(' . $modifiers . ')\b((?:\s*:\s*(?:' . $string . '|[^:|}\s]+))*)/';
        preg_match_all($pattern, $code, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($matches as $match) {
            $arguments = [$this->_smartyString($match[1][0])];
            preg_match_all('/:\s*(' . $string . '|[^:|}\s]+)/', $match[3][0], $parameters);
            foreach ($parameters[1] as $parameter) {
                $arguments[] = $this->_smartyString($parameter);
            }
            $this->_add(self::MODIFIERS[$match[2][0]], $arguments, $reference . ':' . $this->_line($code, $match[0][1]));
        }

        preg_match_all('/\{\s*(t|__n|__x|__d)\s+([^}]*)\}/', $code, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($tags as $tag) {
            preg_match_all('/(\w+)\s*=\s*(' . $string . ')/', $tag[2][0], $attributes, PREG_SET_ORDER);
            $values = [];
            foreach ($attributes as $attribute) {
                $values[$attribute[1]] = $this->_smartyString($attribute[2]);
            }
            $id = $values['msg'] ?? $values['singular'] ?? null;
            $this->_add([0, isset($values['context']) ? 1 : null, 2, 3], [$values['domain'] ?? 'default', $values['context'] ?? null, $id, $values['plural'] ?? null], $reference . ':' . $this->_line($code, $tag[0][1]));
        }
        return $this;
    }

/**
 * The messages found, by domain.
 *
 * @return array<string, array<string, array{id: string, plural: string|null, context: string|null, references: list<string>}>>
 */
    public function messages(): array {
        ksort($this->_messages);
        return $this->_messages;
    }

/**
 * The messages of a domain as a gettext template.
 *
 * @param string $domain Domain.
 * @return string
 */
    public function pot(string $domain = 'default'): string {
        $out = "msgid \"\"\nmsgstr \"\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n\"Content-Transfer-Encoding: 8bit\\n\"\n\"Plural-Forms: nplurals=2; plural=(n != 1);\\n\"\n";
        foreach ($this->messages()[$domain] ?? [] as $message) {
            $out .= "\n" . $this->_entry($message);
        }
        return $out;
    }

/**
 * A .po file with the messages of a domain it lacks added (untranslated)
 * at its end; what it has is left as it is.
 *
 * @param string $po Contents of the .po file.
 * @param string $domain Domain.
 * @return array{0: string, 1: int} The new contents and how many were added.
 */
    public function update(string $po, string $domain = 'default'): array {
        $existing = static::keys($po);
        $added = 0;
        $newline = str_contains($po, "\r\n") ? "\r\n" : "\n";
        foreach ($this->messages()[$domain] ?? [] as $key => $message) {
            if (isset($existing[$key])) {
                continue;
            }
            $po = rtrim($po) . $newline . $newline . str_replace("\n", $newline, rtrim($this->_entry($message)));
            $added++;
        }
        return [$added ? $po . $newline : $po, $added];
    }

/**
 * The keys ("context\x04id") of the messages of a .po file.
 *
 * @param string $po Contents of the .po file.
 * @return array<string, true>
 */
    public static function keys(string $po): array {
        $keys = [];
        $context = null;
        $id = null;
        $field = null;
        foreach (preg_split('/\r?\n/', $po) as $line) {
            $line = trim($line);
            if (preg_match('/^(msgctxt|msgid|msgid_plural|msgstr(?:\[\d+\])?)\s+"(.*)"$/', $line, $match)) {
                if ($match[1] === 'msgctxt') {
                    $context = stripcslashes($match[2]);
                } elseif ($match[1] === 'msgid') {
                    $id = stripcslashes($match[2]);
                }
                $field = $match[1];
            } elseif ($line !== '' && $line[0] === '"' && in_array($field, ['msgctxt', 'msgid'], true)) {
                $value = stripcslashes(substr($line, 1, -1));
                if ($field === 'msgctxt') {
                    $context .= $value;
                } else {
                    $id .= $value;
                }
            } elseif ($line === '' || str_starts_with($line, '#')) {
                if ($id !== null && $id !== '') {
                    $keys[($context !== null ? $context . "\x04" : '') . $id] = true;
                }
                if ($line === '') {
                    $context = $id = $field = null;
                }
            }
        }
        if ($id !== null && $id !== '') {
            $keys[($context !== null ? $context . "\x04" : '') . $id] = true;
        }
        return $keys;
    }

/**
 * Adds a message from the arguments of a call.
 *
 * @param array{0: int|null, 1: int|null, 2: int, 3: int|null} $positions Domain, context, singular, plural.
 * @param list<string|null> $arguments Arguments (null when not a literal string).
 * @param string $reference File and line.
 * @return void
 */
    protected function _add(array $positions, array $arguments, string $reference): void {
        [$domainAt, $contextAt, $singularAt, $pluralAt] = $positions;
        $id = $arguments[$singularAt] ?? null;
        if (!is_string($id) || $id === '') {
            return;
        }
        $domain = $domainAt === null ? 'default' : ($arguments[$domainAt] ?? null);
        $context = $contextAt === null ? null : ($arguments[$contextAt] ?? null);
        if (!is_string($domain) || $domain === '' || ($contextAt !== null && !is_string($context))) {
            return;
        }
        if ($context === '') {
            $context = null;
        }
        $plural = $pluralAt === null ? null : ($arguments[$pluralAt] ?? null);
        $key = ($context !== null ? $context . "\x04" : '') . $id;

        $message = $this->_messages[$domain][$key] ?? ['id' => $id, 'plural' => null, 'context' => $context, 'references' => []];
        if (is_string($plural) && $message['plural'] === null) {
            $message['plural'] = $plural;
        }
        if (!in_array($reference, $message['references'], true)) {
            $message['references'][] = $reference;
        }
        $this->_messages[$domain][$key] = $message;
    }

/**
 * The arguments of a PHP call: each literal string (or literal strings
 * joined with "."), null for anything else.
 *
 * @param array $tokens Tokens.
 * @param int $start Index after "(".
 * @return list<string|null>
 */
    protected function _phpArguments(array $tokens, int $start): array {
        $arguments = [];
        $current = [];
        $depth = 0;
        for ($i = $start, $count = count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];
            if (in_array($token, ['(', '[', '{'], true) || (is_array($token) && in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
                $depth++;
            } elseif (in_array($token, [')', ']', '}'], true)) {
                if ($depth === 0) {
                    $arguments[] = $this->_phpString($current);
                    break;
                }
                $depth--;
            } elseif ($token === ',' && $depth === 0) {
                $arguments[] = $this->_phpString($current);
                $current = [];
                continue;
            }
            $current[] = $token;
        }
        return $arguments;
    }

/**
 * The value of an argument made only of literal strings and ".", or null.
 *
 * @param array $tokens Tokens of the argument.
 * @return string|null
 */
    protected function _phpString(array $tokens): ?string {
        if (!$tokens) {
            return null;
        }
        $value = '';
        foreach ($tokens as $index => $token) {
            if ($index % 2 === 1) {
                if ($token !== '.') {
                    return null;
                }
                continue;
            }
            if (!is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING) {
                return null;
            }
            $value .= $this->_unquote($token[1]);
        }
        return count($tokens) % 2 === 1 ? $value : null;
    }

/**
 * A quoted literal, unquoted (no variables: the token is constant).
 *
 * @param string $literal Literal with its quotes.
 * @return string
 */
    protected function _unquote(string $literal): string {
        $body = substr($literal, 1, -1);
        if ($literal[0] === "'") {
            return str_replace(['\\\\', "\\'"], ['\\', "'"], $body);
        }
        return stripcslashes(str_replace('\\$', '$', $body));
    }

/**
 * A Smarty value: a quoted string unquoted, null for a variable or a number.
 *
 * @param string $value Value.
 * @return string|null
 */
    protected function _smartyString(string $value): ?string {
        if ($value === '' || !in_array($value[0], ["'", '"'], true)) {
            return null;
        }
        return $this->_unquote($value);
    }

/**
 * The line of an offset.
 *
 * @param string $code Code.
 * @param int $offset Offset.
 * @return int
 */
    protected function _line(string $code, int $offset): int {
        return substr_count($code, "\n", 0, $offset) + 1;
    }

/**
 * A file name relative to the root, with "/".
 *
 * @param string $file File.
 * @return string
 */
    protected function _reference(string $file): string {
        $file = str_replace('\\', '/', $file);
        if ($this->_root !== '' && str_starts_with($file, $this->_root . '/')) {
            return substr($file, strlen($this->_root) + 1);
        }
        return $file;
    }

/**
 * A message as a .po entry, untranslated.
 *
 * @param array{id: string, plural: string|null, context: string|null, references: list<string>} $message Message.
 * @return string
 */
    protected function _entry(array $message): string {
        $out = '';
        foreach ($message['references'] as $reference) {
            $out .= '#: ' . $reference . "\n";
        }
        if (preg_match('/%(\d+\$)?[-+ 0#]*\d*(\.\d+)?[bcdeEfFgGosuxX]/', $message['id'])) {
            $out .= "#, php-format\n";
        }
        if ($message['context'] !== null) {
            $out .= 'msgctxt ' . $this->_quote($message['context']) . "\n";
        }
        $out .= 'msgid ' . $this->_quote($message['id']) . "\n";
        if ($message['plural'] !== null) {
            $out .= 'msgid_plural ' . $this->_quote($message['plural']) . "\n";
            $out .= "msgstr[0] \"\"\nmsgstr[1] \"\"\n";
        } else {
            $out .= "msgstr \"\"\n";
        }
        return $out;
    }

/**
 * A string as a .po value (several lines when it has line breaks).
 *
 * @param string $value Value.
 * @return string
 */
    protected function _quote(string $value): string {
        $escaped = addcslashes($value, "\\\"\t\r");
        if (!str_contains($value, "\n")) {
            return '"' . $escaped . '"';
        }
        $lines = explode("\n", $escaped);
        $last = array_pop($lines);
        $out = "\"\"\n";
        foreach ($lines as $line) {
            $out .= '"' . $line . "\\n\"\n";
        }
        if ($last !== '') {
            $out .= '"' . $last . "\"\n";
        }
        return rtrim($out, "\n");
    }

}
