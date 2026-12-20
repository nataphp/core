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
 * @since         NataPHP 3.11.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */
namespace Nata\Database\Query;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use InvalidArgumentException;
use Nata\Database\Query;

/**
 * An SQL function call, or a bound value, built by `$query->func()`.
 *
 * Its SQL never contains a value: a string argument is a column name (checked
 * and quoted), a number, a boolean or null is bound, and a text value is
 * bound through `$query->func()->value('text')`. Another expression, a
 * `QueryExpression`, a `CaseExpression` or a subquery is written as its SQL,
 * with its parameters.
 *
 * It is immutable, and goes where SQL goes: `select(['total' => $expr])`,
 * a condition value (`['Orders.total >' => $expr]`), either side of the
 * comparisons of a closure (`$exp->gt($expr, 1)`), and `order($expr, 'DESC')`.
 */
class FunctionExpression {

/**
 * A column name, optionally with its table alias.
 *
 * @var string
 */
    const IDENTIFIER = '/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/';

/**
 * SQL of the expression.
 *
 * @var string
 */
    private string $_sql;

/**
 * Bound values, in the order of their placeholders.
 *
 * @var array
 */
    private array $_params = [];

/**
 * Constructor.
 *
 * The template is the core's, never the application's: `SUM(%s)`, with `%s`
 * the arguments joined by the separator.
 *
 * @param string $template SQL with `%s` for the arguments.
 * @param array $arguments Arguments: columns, values, expressions.
 * @param \Doctrine\DBAL\Platforms\AbstractPlatform $platform Platform that quotes the columns.
 * @param string $separator Between the arguments.
 * @param array $params Values bound before those of the arguments.
 * @param bool $allowStar Whether `*` is an argument (COUNT(*)).
 * @throws \InvalidArgumentException For a string that is not a column name.
 */
    public function __construct(string $template, array $arguments, AbstractPlatform $platform, string $separator = ', ', array $params = [], bool $allowStar = false) {
        $this->_params = $params;
        $sql = [];
        foreach ($arguments as $argument) {
            $sql[] = $this->_argument($argument, $platform, $allowStar);
        }
        $this->_sql = sprintf($template, implode($separator, $sql));
    }

/**
 * SQL of the expression, with `?` for its values.
 *
 * @return string
 */
    public function getSql(): string {
        return $this->_sql;
    }

/**
 * Bound values, in the order of their placeholders.
 *
 * @return array
 */
    public function getParams(): array {
        return $this->_params;
    }

/**
 * SQL of one argument; its values are added to the parameters.
 *
 * @param mixed $argument Argument.
 * @param \Doctrine\DBAL\Platforms\AbstractPlatform $platform Platform.
 * @param bool $allowStar Whether `*` is accepted.
 * @return string
 * @throws \InvalidArgumentException For a string that is not a column name, or an unknown type.
 */
    private function _argument(mixed $argument, AbstractPlatform $platform, bool $allowStar): string {
        if ($argument instanceof FunctionExpression) {
            $this->_params = array_merge($this->_params, $argument->getParams());
            return $argument->getSql();
        }
        if ($argument instanceof QueryExpression || $argument instanceof CaseExpression) {
            $this->_params = array_merge($this->_params, $argument->getParams());
            return '(' . $argument->getSql() . ')';
        }
        if ($argument instanceof Query) {
            // SQL first: an ORM query only adds some parameters when it builds its SQL
            $sql = $argument->sql();
            $this->_params = array_merge($this->_params, $argument->params());
            return '(' . $sql . ')';
        }
        if ($argument === null) {
            return 'NULL';
        }
        if (is_bool($argument)) {
            $this->_params[] = (int)$argument;
            return '?';
        }
        if (is_int($argument) || is_float($argument)) {
            $this->_params[] = $argument;
            return '?';
        }
        if (is_string($argument)) {
            if ($argument === '*' && $allowStar) {
                return '*';
            }
            if (!preg_match(static::IDENTIFIER, $argument)) {
                throw new InvalidArgumentException(sprintf(
                    'func(): "%s" is not a column name. A string argument is a column; pass a text value as $query->func()->value(\'%s\')',
                    $argument,
                    $argument
                ));
            }
            return Query::quoteColumn($argument, $platform);
        }
        throw new InvalidArgumentException(sprintf('func(): an argument of type %s is not supported', get_debug_type($argument)));
    }
}
