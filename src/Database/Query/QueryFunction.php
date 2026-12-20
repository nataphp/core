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
 * @since         NataPHP 1.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */
namespace Nata\Database\Query;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Platforms\TrimMode;
use InvalidArgumentException;
use Nata\Database\Connection;

/**
 * Builds SQL functions for a query: `$query->func()`.
 *
 * Every method returns a new FunctionExpression; the builder keeps nothing,
 * so one builder makes as many expressions as needed. A string argument is a
 * column name (checked and quoted), a number, a boolean or null a bound
 * value, a text value `value('text')`, and another expression or a subquery
 * is nested:
 *
 * ```php
 * $func = $query->func();
 * $query->select([
 *     'Customers.id',
 *     'orders' => $func->count('Orders.id'),
 *     'spent' => $func->coalesce($func->sum('Orders.total'), 0),
 *     'label' => $func->concat('Customers.name', $func->value(' – '), 'Customers.city'),
 * ])
 *     ->where(['Orders.total >' => $func->value(10)])
 *     ->having(fn($exp) => $exp->gt($func->count('Orders.id'), 2))
 *     ->order($func->sum('Orders.total'), 'DESC');
 * ```
 *
 * This class writes the SQL most databases share; a subclass per server
 * rewrites only what differs there (`QueryFunction\MySql`,
 * `QueryFunction\Sqlite`). `QueryFunction::create()` picks the class for
 * the platform of the connection, and `register()` sets another, e.g. an
 * application's own subclass with functions of its server.
 */
class QueryFunction {

/**
 * Builder class by platform class: the first the platform is an instance of wins.
 *
 * @var array<class-string, class-string>
 */
    protected static array $_classes = [
        AbstractMySQLPlatform::class => QueryFunction\MySql::class,
        SQLitePlatform::class => QueryFunction\Sqlite::class,
    ];

/**
 * The builder for a connection: the class registered for its platform, or this one.
 *
 * @param \Nata\Database\Connection $connection Database connection.
 * @return static
 */
    public static function create(Connection $connection): QueryFunction {
        $platform = $connection->getDoctrineConnection()->getDatabasePlatform();
        foreach (static::$_classes as $platformClass => $builderClass) {
            if ($platform instanceof $platformClass) {
                return new $builderClass($connection);
            }
        }
        return new QueryFunction($connection);
    }

/**
 * Sets the builder class of a platform (and of the platforms that extend it).
 *
 * @param class-string $platformClass A Doctrine platform class.
 * @param class-string $builderClass A subclass of QueryFunction.
 * @return void
 * @throws \InvalidArgumentException If the builder is not a QueryFunction.
 */
    public static function register(string $platformClass, string $builderClass): void {
        if (!is_a($builderClass, QueryFunction::class, true)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a %s', $builderClass, QueryFunction::class));
        }
        static::$_classes = [$platformClass => $builderClass] + static::$_classes;
    }

/**
 * A function name for call().
 *
 * @var string
 */
    const NAME = '/^[A-Za-z_][A-Za-z0-9_]*$/';

/**
 * Database platform.
 *
 * @var \Doctrine\DBAL\Platforms\AbstractPlatform
 */
    protected AbstractPlatform $_platform;

/**
 * Constructor.
 *
 * @param \Nata\Database\Connection $connection Database connection
 * @return void
 */
    public function __construct(Connection $connection) {
        $this->_platform = $connection->getDoctrineConnection()->getDatabasePlatform();
    }

/**
 * COUNT(): of the rows (`*`, the default), or of the non-null values of an argument.
 *
 * @param mixed $argument Column, expression, or `*`.
 * @param bool $distinct Count each value once.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function count(mixed $argument = '*', bool $distinct = false): FunctionExpression {
        if ($distinct && $argument === '*') {
            throw new InvalidArgumentException('func()->count(): DISTINCT needs a column, not *');
        }
        return $this->_make($distinct ? 'COUNT(DISTINCT %s)' : 'COUNT(%s)', [$argument], ', ', true);
    }

/**
 * SUM().
 *
 * @param mixed $argument Column or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function sum(mixed $argument): FunctionExpression {
        return $this->_make('SUM(%s)', [$argument]);
    }

/**
 * AVG().
 *
 * @param mixed $argument Column or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function avg(mixed $argument): FunctionExpression {
        return $this->_make('AVG(%s)', [$argument]);
    }

/**
 * MIN() of the rows.
 *
 * @param mixed $argument Column or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function min(mixed $argument): FunctionExpression {
        return $this->_make('MIN(%s)', [$argument]);
    }

/**
 * MAX() of the rows.
 *
 * @param mixed $argument Column or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function max(mixed $argument): FunctionExpression {
        return $this->_make('MAX(%s)', [$argument]);
    }

/**
 * COALESCE(): the first argument that is not null.
 *
 * @param mixed ...$arguments Columns, values, expressions.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function coalesce(mixed ...$arguments): FunctionExpression {
        $this->_atLeast('coalesce', $arguments, 2);
        return $this->_make('COALESCE(%s)', $arguments);
    }

/**
 * The arguments joined as one text.
 *
 * @param mixed ...$arguments Columns, values, expressions.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function concat(mixed ...$arguments): FunctionExpression {
        $this->_atLeast('concat', $arguments, 2);
        // In parentheses: some platforms write "a || b", and || is weaker than + in PostgreSQL
        return $this->_delegate(fn(string ...$sql) => '(' . $this->_platform->getConcatExpression(...$sql) . ')', $arguments);
    }

/**
 * LOWER().
 *
 * @param mixed $argument Column or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function lower(mixed $argument): FunctionExpression {
        return $this->_make('LOWER(%s)', [$argument]);
    }

/**
 * UPPER().
 *
 * @param mixed $argument Column or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function upper(mixed $argument): FunctionExpression {
        return $this->_make('UPPER(%s)', [$argument]);
    }

/**
 * The length of a text in characters.
 *
 * @param mixed $argument Column or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function length(mixed $argument): FunctionExpression {
        return $this->_delegate(fn(string $sql) => $this->_platform->getLengthExpression($sql), [$argument]);
    }

/**
 * A text without the spaces (or a given character) at its ends.
 *
 * @param mixed $argument Column or expression.
 * @param string $side `both`, `leading` or `trailing`.
 * @param mixed $character Character to remove, as an argument (`value('0')`), or null for spaces.
 * @return \Nata\Database\Query\FunctionExpression
 * @throws \InvalidArgumentException For another side.
 */
    public function trim(mixed $argument, string $side = 'both', mixed $character = null): FunctionExpression {
        $modes = ['both' => TrimMode::BOTH, 'leading' => TrimMode::LEADING, 'trailing' => TrimMode::TRAILING];
        if (!isset($modes[$side])) {
            throw new InvalidArgumentException(sprintf('func()->trim(): the side is both, leading or trailing, not "%s"', $side));
        }
        $mode = $character === null && $side === 'both' ? TrimMode::UNSPECIFIED : $modes[$side];
        if ($character === null) {
            return $this->_delegate(fn(string $sql) => $this->_platform->getTrimExpression($sql, $mode), [$argument]);
        }
        return $this->_delegate(fn(string $sql, string $char) => $this->_platform->getTrimExpression($sql, $mode, $char), [$argument, $character]);
    }

/**
 * Part of a text, from a position (1 is the first character).
 *
 * @param mixed $argument Column or expression.
 * @param mixed $start Position.
 * @param mixed $length Characters, or null for the rest.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function substring(mixed $argument, mixed $start, mixed $length = null): FunctionExpression {
        if ($length === null) {
            return $this->_delegate(fn(string $sql, string $from) => $this->_platform->getSubstringExpression($sql, $from), [$argument, $start]);
        }
        return $this->_delegate(fn(string $sql, string $from, string $size) => $this->_platform->getSubstringExpression($sql, $from, $size), [$argument, $start, $length]);
    }

/**
 * The position of a text in another (1 for the first character, 0 when it is not there).
 *
 * @param mixed $argument Column or expression searched.
 * @param mixed $substring Text looked for (`value('x')`).
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function locate(mixed $argument, mixed $substring): FunctionExpression {
        return $this->_delegate(fn(string $sql, string $sub) => $this->_platform->getLocateExpression($sql, $sub), [$argument, $substring]);
    }

/**
 * The remainder of a division.
 *
 * @param mixed $dividend Column, number or expression.
 * @param mixed $divisor Column, number or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function mod(mixed $dividend, mixed $divisor): FunctionExpression {
        return $this->_delegate(fn(string $a, string $b) => $this->_platform->getModExpression($a, $b), [$dividend, $divisor]);
    }

/**
 * Days from one date to another: `$date1 - $date2`.
 *
 * @param mixed $date1 Column or expression.
 * @param mixed $date2 Column or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function dateDiff(mixed $date1, mixed $date2): FunctionExpression {
        return $this->_delegate(fn(string $a, string $b) => $this->_platform->getDateDiffExpression($a, $b), [$date1, $date2]);
    }

/**
 * A date plus an amount of a unit. A negative number subtracts; an amount
 * that is a column or an expression must not be negative: use dateSub().
 *
 * @param mixed $date Column or expression.
 * @param mixed $amount Number, column or expression.
 * @param string $unit `seconds`, `minutes`, `hours`, `days`, `weeks`, `months`, `quarters` or `years`.
 * @return \Nata\Database\Query\FunctionExpression
 * @throws \InvalidArgumentException For another unit.
 */
    public function dateAdd(mixed $date, mixed $amount, string $unit): FunctionExpression {
        if ((is_int($amount) || is_float($amount)) && $amount < 0) {
            return $this->_dateShift('Sub', $date, -$amount, $unit);
        }
        return $this->_dateShift('Add', $date, $amount, $unit);
    }

/**
 * A date minus an amount of a unit.
 *
 * @param mixed $date Column or expression.
 * @param mixed $amount Number, column or expression, not negative.
 * @param string $unit `seconds`, `minutes`, `hours`, `days`, `weeks`, `months`, `quarters` or `years`.
 * @return \Nata\Database\Query\FunctionExpression
 * @throws \InvalidArgumentException For another unit.
 */
    public function dateSub(mixed $date, mixed $amount, string $unit): FunctionExpression {
        return $this->_dateShift('Sub', $date, $amount, $unit);
    }

/**
 * dateAdd() and dateSub(): Doctrine's getDateAdd…Expression() or getDateSub…Expression().
 *
 * @param string $direction `Add` or `Sub`.
 * @param mixed $date Column or expression.
 * @param mixed $amount Number, column or expression.
 * @param string $unit Unit.
 * @return \Nata\Database\Query\FunctionExpression
 * @throws \InvalidArgumentException For another unit.
 */
    protected function _dateShift(string $direction, mixed $date, mixed $amount, string $unit): FunctionExpression {
        $units = [
            'seconds' => 'Seconds',
            'minutes' => 'Minutes',
            'hours' => 'Hour',
            'days' => 'Days',
            'weeks' => 'Weeks',
            'months' => 'Month',
            'quarters' => 'Quarters',
            'years' => 'Years',
        ];
        if (!isset($units[$unit])) {
            throw new InvalidArgumentException(sprintf('func()->date%s(): the unit is one of %s, not "%s"', $direction, implode(', ', array_keys($units)), $unit));
        }
        $method = 'getDate' . $direction . $units[$unit] . 'Expression';
        return $this->_delegate(fn(string $sql, string $by) => $this->_platform->{$method}($sql, $by), [$date, $amount]);
    }

/**
 * ROUND() to a number of decimals.
 *
 * @param mixed $argument Column or expression.
 * @param int $decimals Decimals.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function round(mixed $argument, int $decimals = 0): FunctionExpression {
        return $this->_make('ROUND(%s)', [$argument, $decimals]);
    }

/**
 * ABS().
 *
 * @param mixed $argument Column or expression.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function abs(mixed $argument): FunctionExpression {
        return $this->_make('ABS(%s)', [$argument]);
    }

/**
 * The greatest of the arguments.
 *
 * @param mixed ...$arguments Columns, values, expressions.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function greatest(mixed ...$arguments): FunctionExpression {
        $this->_atLeast('greatest', $arguments, 2);
        return $this->_make('GREATEST(%s)', $arguments);
    }

/**
 * The least of the arguments.
 *
 * @param mixed ...$arguments Columns, values, expressions.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function least(mixed ...$arguments): FunctionExpression {
        $this->_atLeast('least', $arguments, 2);
        return $this->_make('LEAST(%s)', $arguments);
    }

/**
 * The current date and time of the database (CURRENT_TIMESTAMP).
 *
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function now(): FunctionExpression {
        return $this->_delegate(fn() => $this->_platform->getCurrentTimestampSQL(), []);
    }

/**
 * A value, bound: the way to give a function a text (`'pending'` would be read as a column).
 *
 * @param string|int|float|bool|null $value Value.
 * @return \Nata\Database\Query\FunctionExpression
 */
    public function value(string|int|float|bool|null $value): FunctionExpression {
        if ($value === null) {
            return $this->_make('NULL', []);
        }
        return new FunctionExpression('?', [], $this->_platform, ', ', [is_bool($value) ? (int)$value : $value]);
    }

/**
 * Any other function, by name: `call('DATE', ['Orders.created'])`.
 *
 * The name is checked (letters, digits, _); the arguments follow the same
 * rules as every function's.
 *
 * @param string $name Function name.
 * @param array $arguments Columns, values, expressions.
 * @return \Nata\Database\Query\FunctionExpression
 * @throws \InvalidArgumentException For a name that is not a function name.
 */
    public function call(string $name, array $arguments = []): FunctionExpression {
        if (!preg_match(static::NAME, $name)) {
            throw new InvalidArgumentException(sprintf('func()->call(): "%s" is not a function name', $name));
        }
        return $this->_make(strtoupper($name) . '(%s)', array_values($arguments));
    }

/**
 * A new expression.
 *
 * @param string $template SQL with `%s` for the arguments.
 * @param array $arguments Arguments.
 * @param string $separator Between the arguments.
 * @param bool $allowStar Whether `*` is an argument.
 * @return \Nata\Database\Query\FunctionExpression
 */
    protected function _make(string $template, array $arguments, string $separator = ', ', bool $allowStar = false): FunctionExpression {
        return new FunctionExpression($template, $arguments, $this->_platform, $separator, [], $allowStar);
    }

/**
 * A new expression whose SQL the Doctrine platform writes.
 *
 * Doctrine knows how each server writes these functions, and some put the
 * arguments in another order (LOCATE(sub, text) in MySQL, INSTR(text, sub)
 * in SQLite). Each argument goes to the platform as a marker; the values are
 * then bound in the order the markers come out, and a marker the platform
 * repeats binds its values again.
 *
 * @param callable $render Gets the SQL of each argument, returns the SQL.
 * @param array $arguments Arguments.
 * @return \Nata\Database\Query\FunctionExpression
 */
    protected function _delegate(callable $render, array $arguments): FunctionExpression {
        $parts = [];
        $markers = [];
        foreach (array_values($arguments) as $index => $argument) {
            $parts[$index] = new FunctionExpression('%s', [$argument], $this->_platform);
            $markers[] = '__nata_argument_' . $index . '__';
        }

        $params = [];
        $sql = preg_replace_callback('/__nata_argument_(\d+)__/', function (array $match) use ($parts, &$params) {
            $part = $parts[(int)$match[1]];
            array_push($params, ...$part->getParams());
            return $part->getSql();
        }, $render(...$markers));

        return new FunctionExpression(str_replace('%', '%%', $sql), [], $this->_platform, ', ', $params);
    }

/**
 * Refuses a function given fewer arguments than it needs.
 *
 * @param string $function Function name.
 * @param array $arguments Arguments.
 * @param int $minimum Fewest arguments.
 * @return void
 * @throws \InvalidArgumentException When there are fewer.
 */
    protected function _atLeast(string $function, array $arguments, int $minimum): void {
        if (count($arguments) < $minimum) {
            throw new InvalidArgumentException(sprintf('func()->%s() needs at least %d arguments', $function, $minimum));
        }
    }
}
