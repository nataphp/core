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
 * @since         NataPHP 3.12.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\I18n;

use Closure;
use InvalidArgumentException;

/**
 * The plural rule of a catalogue, from its gettext `Plural-Forms` header:
 * `nplurals=2; plural=(n != 1);`.
 *
 * The expression is parsed, never evaluated as code: only `n`, integers,
 * parentheses and the C operators gettext allows are accepted.
 */
class PluralForms {

/**
 * The rule used when a catalogue has no header: English, `n != 1`.
 *
 * @var string
 */
    const DEFAULT = 'nplurals=2; plural=(n != 1);';

/**
 * Rules already parsed, by header.
 *
 * @var array<string, \Nata\I18n\PluralForms>
 */
    private static array $_parsed = [];

/**
 * Number of plural forms.
 *
 * @var int
 */
    public readonly int $count;

/**
 * The expression, rebuilt from its tokens.
 *
 * @var string
 */
    public readonly string $expression;

/**
 * The compiled rule: the form index for a number.
 *
 * @var \Closure
 */
    protected Closure $_rule;

/**
 * Tokens being parsed.
 *
 * @var list<string>
 */
    private array $_tokens = [];

/**
 * Position in the tokens.
 *
 * @var int
 */
    private int $_position = 0;

/**
 * The rule of a header, parsed once per process.
 *
 * @param string|null $header The `Plural-Forms` value; null or empty for the default rule.
 * @return static
 * @throws \InvalidArgumentException If the header is not a valid rule.
 */
    public static function parse(?string $header): PluralForms {
        $header = trim((string)$header);
        if ($header === '') {
            $header = self::DEFAULT;
        }
        return self::$_parsed[$header] ??= new PluralForms($header);
    }

/**
 * Constructor.
 *
 * @param string $header The `Plural-Forms` value.
 * @throws \InvalidArgumentException If the header is not a valid rule.
 */
    public function __construct(string $header) {
        if (!preg_match('/nplurals\s*=\s*(\d+)/', $header, $count)) {
            throw new InvalidArgumentException(sprintf('Plural-Forms "%s" has no nplurals', $header));
        }
        if (!preg_match('/plural\s*=\s*([^;]+)/', $header, $expression)) {
            throw new InvalidArgumentException(sprintf('Plural-Forms "%s" has no plural expression', $header));
        }
        $this->count = max(1, (int)$count[1]);

        $this->_tokens = $this->_tokenize($expression[1], $header);
        $this->_position = 0;
        $rule = $this->_ternary();
        if ($this->_position !== count($this->_tokens)) {
            throw new InvalidArgumentException(sprintf('Plural-Forms "%s" has an unexpected "%s"', $header, $this->_tokens[$this->_position]));
        }
        $this->expression = implode(' ', $this->_tokens);
        $this->_rule = $rule;
        $this->_tokens = [];
    }

/**
 * The form index for a number, between 0 and count - 1.
 *
 * @param int|float|string $number The number.
 * @return int
 */
    public function index(int|float|string $number): int {
        $index = (int)($this->_rule)(abs((int)$number));
        if ($index < 0 || $index >= $this->count) {
            return 0;
        }
        return $index;
    }

/**
 * Splits an expression into tokens.
 *
 * @param string $expression The expression.
 * @param string $header The header, for errors.
 * @return list<string>
 * @throws \InvalidArgumentException On a character a rule cannot have.
 */
    private function _tokenize(string $expression, string $header): array {
        preg_match_all('/\s*(\d+|n|==|!=|<=|>=|&&|\|\||[-+*\/%<>!?:()])|\s*(\S)/', $expression, $matches, PREG_SET_ORDER);
        $tokens = [];
        foreach ($matches as $match) {
            if (isset($match[2]) && $match[2] !== '') {
                throw new InvalidArgumentException(sprintf('Plural-Forms "%s" has an invalid "%s"', $header, $match[2]));
            }
            $tokens[] = $match[1];
        }
        if (!$tokens) {
            throw new InvalidArgumentException(sprintf('Plural-Forms "%s" has an empty expression', $header));
        }
        return $tokens;
    }

/**
 * The next token, without taking it.
 *
 * @return string|null
 */
    private function _peek(): ?string {
        return $this->_tokens[$this->_position] ?? null;
    }

/**
 * Takes the next token if it is one of these.
 *
 * @param string ...$tokens Accepted tokens.
 * @return string|null The token taken.
 */
    private function _accept(string ...$tokens): ?string {
        $token = $this->_peek();
        if ($token !== null && in_array($token, $tokens, true)) {
            $this->_position++;
            return $token;
        }
        return null;
    }

/**
 * Takes a token that must be there.
 *
 * @param string $token The token.
 * @return void
 * @throws \InvalidArgumentException When it is not.
 */
    private function _expect(string $token): void {
        if ($this->_accept($token) === null) {
            throw new InvalidArgumentException(sprintf('Plural-Forms expression expects "%s"', $token));
        }
    }

/**
 * `a ? b : c`
 *
 * @return \Closure
 */
    private function _ternary(): Closure {
        $condition = $this->_binary(0);
        if ($this->_accept('?') === null) {
            return $condition;
        }
        $then = $this->_ternary();
        $this->_expect(':');
        $else = $this->_ternary();
        return fn(int $n): int => $condition($n) ? $then($n) : $else($n);
    }

/**
 * Binary operators by precedence, lowest first.
 *
 * @var list<list<string>>
 */
    const PRECEDENCE = [['||'], ['&&'], ['==', '!='], ['<', '>', '<=', '>='], ['+', '-'], ['*', '/', '%']];

/**
 * Binary operators of a precedence level and the levels above it.
 *
 * @param int $level Index in PRECEDENCE.
 * @return \Closure
 */
    private function _binary(int $level): Closure {
        if ($level === count(self::PRECEDENCE)) {
            return $this->_unary();
        }
        $left = $this->_binary($level + 1);
        while (($operator = $this->_accept(...self::PRECEDENCE[$level])) !== null) {
            $right = $this->_binary($level + 1);
            $left = $this->_operation($operator, $left, $right);
        }
        return $left;
    }

/**
 * A binary operation, with C semantics on integers.
 *
 * @param string $operator Operator.
 * @param \Closure $left Left operand.
 * @param \Closure $right Right operand.
 * @return \Closure
 */
    private function _operation(string $operator, Closure $left, Closure $right): Closure {
        return match ($operator) {
            '||' => fn(int $n): int => (int)($left($n) || $right($n)),
            '&&' => fn(int $n): int => (int)($left($n) && $right($n)),
            '==' => fn(int $n): int => (int)($left($n) === $right($n)),
            '!=' => fn(int $n): int => (int)($left($n) !== $right($n)),
            '<' => fn(int $n): int => (int)($left($n) < $right($n)),
            '>' => fn(int $n): int => (int)($left($n) > $right($n)),
            '<=' => fn(int $n): int => (int)($left($n) <= $right($n)),
            '>=' => fn(int $n): int => (int)($left($n) >= $right($n)),
            '+' => fn(int $n): int => $left($n) + $right($n),
            '-' => fn(int $n): int => $left($n) - $right($n),
            '*' => fn(int $n): int => $left($n) * $right($n),
            '/' => fn(int $n): int => ($divisor = $right($n)) === 0 ? 0 : intdiv($left($n), $divisor),
            '%' => fn(int $n): int => ($divisor = $right($n)) === 0 ? 0 : $left($n) % $divisor,
        };
    }

/**
 * `!a`, `-a`, `n`, a number or `( … )`.
 *
 * @return \Closure
 * @throws \InvalidArgumentException On a missing operand.
 */
    private function _unary(): Closure {
        if ($this->_accept('!') !== null) {
            $operand = $this->_unary();
            return fn(int $n): int => (int)!$operand($n);
        }
        if ($this->_accept('(') !== null) {
            $inner = $this->_ternary();
            $this->_expect(')');
            return $inner;
        }
        if ($this->_accept('n') !== null) {
            return fn(int $n): int => $n;
        }
        $token = $this->_peek();
        if ($token !== null && ctype_digit($token)) {
            $this->_position++;
            $value = (int)$token;
            return fn(int $n): int => $value;
        }
        throw new InvalidArgumentException(sprintf('Plural-Forms expression has no operand at "%s"', $token ?? 'end'));
    }

}
