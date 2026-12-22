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

use Nata\Core\App;
use Nata\Core\Configure;

/**
 * The dictionaries i18n.js reads (public/i18n/<code>.js) and their list
 * (languages.json, with the version of each).
 *
 * I18n writes a language's dictionary whenever it compiles that language's
 * `default` catalogue (the .po/.mo changed, or there was no compiled one),
 * so the browser always has the translations PHP has, without a command;
 * `generate_i18n_js` writes them all at once (e.g. on deploy). Nothing is
 * written when the folder does not exist or cannot be written to.
 */
class JavascriptDictionary {

/**
 * The folder of the dictionaries: Configure `I18n.javascriptPath`, else the
 * application's public/i18n/; null to write none.
 *
 * @return string|null Path with trailing DS.
 */
    public static function path(): ?string {
        $path = Configure::read('I18n.javascriptPath');
        if ($path === null) {
            $path = App::path('public/i18n/');
        }
        if ($path === false || $path === '') {
            return null;
        }
        return rtrim((string)$path, '/\\') . DS;
    }

/**
 * The contents of a dictionary.
 *
 * @param string $code Language code.
 * @param array<string, array> $domains Domains => categories => messages.
 * @param \Nata\I18n\PluralForms $rule Plural rule.
 * @return string
 */
    public static function build(string $code, array $domains, PluralForms $rule): string {
        $json = [];
        foreach ($domains as $domain => $categories) {
            $json[$domain] = static::categories($categories);
        }
        $quoted = json_encode($code);
        return 'if(typeof i18n===\'undefined\')i18n={};i18n[' . $quoted . ']=' . json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';'
            // The plural rule as a function: PluralForms only lets n, integers
            // and C operators into its expression.
            . 'i18n[' . $quoted . '][\'%plural\']=function(n){return Number(' . $rule->expression . ');};';
    }

/**
 * Writes the dictionary of a language and updates the list.
 *
 * @param string $code Language code.
 * @param array<string, array> $domains Domains => categories => messages.
 * @param \Nata\I18n\PluralForms $rule Plural rule.
 * @param string|null $directory Folder (the default one when null).
 * @return bool Whether it was written.
 */
    public static function write(string $code, array $domains, PluralForms $rule, ?string $directory = null): bool {
        $directory ??= static::path();
        if ($directory === null || !preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/i', $code)) {
            return false;
        }
        $directory = rtrim($directory, '/\\');
        if (!is_dir($directory) || !is_writable($directory)) {
            return false;
        }
        $file = $directory . DS . $code . '.js';
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporary, static::build($code, $domains, $rule)) === false) {
            return false;
        }
        if (!@rename($temporary, $file)) {
            @unlink($temporary);
            return false;
        }
        static::writeList($directory);
        return true;
    }

/**
 * Whether the dictionary of a language is missing from a folder that could
 * have it.
 *
 * @param string $code Language code.
 * @return bool
 */
    public static function missing(string $code): bool {
        $directory = static::path();
        return $directory !== null && is_dir($directory) && !is_file($directory . $code . '.js');
    }

/**
 * Writes the list of the dictionaries of a folder (languages.json): every
 * <code>.js there with its version (last change), which i18n.js adds to the
 * file's URL so a browser never keeps an old one.
 *
 * @param string $directory Folder.
 * @return array|null Codes written (sorted), or null when the folder is missing or not writable.
 */
    public static function writeList(string $directory): ?array {
        $directory = rtrim($directory, '/\\');
        if ($directory === '' || !is_dir($directory)) {
            return null;
        }
        $versions = [];
        foreach (glob($directory . DS . '*.js') ?: [] as $file) {
            $code = basename($file, '.js');
            if (preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z0-9]{2,8})*$/', $code) === 1) {
                $versions[$code] = (int)filemtime($file);
            }
        }
        ksort($versions);
        $json = $versions ? json_encode($versions) : '{}';
        $list = $directory . DS . 'languages.json';
        $temporary = $list . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporary, $json) === false || !@rename($temporary, $list)) {
            @unlink($temporary);
            return null;
        }
        return array_keys($versions);
    }

/**
 * The categories of a domain as i18n.js reads them: no internal keys, no
 * untranslated message (i18n.js then shows the source text, not a blank).
 *
 * @param array $categories Categories => messages.
 * @return array
 */
    public static function categories(array $categories): array {
        foreach ($categories as $name => $messages) {
            if (!is_array($messages)) {
                continue;
            }
            unset($messages['__lmf__'], $messages['__file__'], $messages['__files__'], $messages['_reversei18n'], $messages['%plural-forms']);
            if (isset($messages['msgctxt_']) && is_array($messages['msgctxt_'])) {
                $messages = $messages['msgctxt_'] + $messages;
                unset($messages['msgctxt_']);
            }
            $categories[$name] = static::_withoutEmpty($messages);
        }
        return $categories;
    }

/**
 * Messages without the empty translations.
 *
 * @param array $messages Messages (contexts nested).
 * @return array
 */
    protected static function _withoutEmpty(array $messages): array {
        foreach ($messages as $id => $translation) {
            if (is_string($id) && str_starts_with($id, 'msgctxt_') && is_array($translation)) {
                $messages[$id] = static::_withoutEmpty($translation);
                continue;
            }
            $forms = array_filter((array)$translation, fn($form) => (string)$form !== '');
            if (!$forms) {
                unset($messages[$id]);
            }
        }
        return $messages;
    }

}
