<?php
/**
 * NataPHP Framework.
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

namespace Nata\Database;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Query\QueryBuilder;
use Nata\Database\Query\Comparison;
use Nata\Database\Query\QueryExpression;
use Nata\Database\Query\FunctionExpression;
use Nata\Database\Query\QueryFunction;
use BadMethodCallException;
use Closure;
use InvalidArgumentException;
use Nata\Core\App;
use Nata\Core\Registry;
use Nata\Database\Exception\DatabaseException;
use Nata\Database\Query\ParameterManager;
use Nata\Database\Query\Upsert;
use Nata\Log\Log;
use Nata\Routing\Router;
use ReflectionProperty;

/**
 * Query builder abstraction for Doctrine Query Builder.
 */
class Query {

/**
 * Database connection.
 *
 * @var Connection
 */
    protected $_connection;

/**
 * Query builder.
 *
 * @var \Doctrine\DBAL\Query\QueryBuilder
 */
    protected $_builder;

/**
 * SQL built.
 *
 * @var string
 */
    protected $_sql;

/**
 * Driver name.
 *
 * @var string
 */
    protected $_driverName;

/**
 * Query SQL type.
 *
 * @var int
 */
    protected $_type = 0;

/**
 * Query options.
 *
 * @var array
 */
    protected $_options = [];

/**
 * Table aliases.
 *
 * @var array
 */
    protected $_aliases = [];

/**
 * Parameter manager instance.
 *
 * @var \Nata\Database\Query\ParameterManager
 */
    protected $_parameterManager;

/**
 * Runtime cache holder.
 *
 * @var array
 */
    protected $_cacheConfig;

/**
 * Runtime cache holder.
 *
 * @var array
 */
    protected $_cacheKey;

/**
 * Runtime cache holder.
 *
 * @var array
 */
    protected static $_runtimeCache = [];


/**
 * Constructor.
 *
 * @param Connection|string $connection
 * @return void
 */
    public function __construct($connection) {
        $this->_connection = $connection;
    }

/**
 * Get connection instance.
 *
 * @return Connection
 */
    public function getConnection(): Connection {
        if (!($this->_connection instanceof Connection)) {
            $this->_connection = ConnectionManager::get($this->_connection);
        }
        return $this->_connection;
    }

/**
 * Get SQL type.
 *
 * @return int Type query
 */
    public function getType() {
        return $this->_type;
    }

/**
 * Get SQL type name.
 *
 * @return string Respective query type
 */
    public function getTypeName() {
        switch ($this->getType()) {
            case 1:
                return 'delete';
            case 2:
                return 'update';
            case 3:
                return 'insert';
            case 4:
                return 'upsert';
            default:
                return 'select';
        }
    }

/**
 * Check if query type is given name/constant.
 *
 * @param string|const $type \Nata\Database\Query constant or type name
 * @return bool True or false
 */
    public function is($type) {
        return $this->getTypeName() === $type;
    }

/**
 * Get query expression instance.
 *
 * @return \Nata\Database\Query\QueryExpression
 */
    public function expr() {
        return new QueryExpression;
    }

/**
 * Get function instance.
 *
 * @return \Nata\Database\Query\QueryFunction
 */
    public function func() {
        return QueryFunction::create($this->getConnection());
    }

/**
 * Get parameter's manager instance.
 *
 * @return ParameterManager
 */
    public function getParameterManager(): ParameterManager {
        if ($this->_parameterManager === null) {
            $this->_parameterManager = new ParameterManager();
        }
        return $this->_parameterManager;
    }

/**
 * Get/Set SQL parameters.
 *
 * @param string|array $param Null to get, string/array to set
 * @param mixed $value Parameter value to set
 * @return $this|array
 */
    public function params($param = null, $value = null) {
        if ($param === null) {
            return $this->getParameterManager()->get();
        }

        if (func_num_args() === 2) {
            $param = [$param => $value];
        }

        $this->getParameterManager()->clear()->add($param);

        return $this;
    }

/**
 * Add SQL parameters.
 *
 * @param string|array $param Null to get, string/array to set
 * @param mixed $value Parameter value to set
 * @return $this
 */
    public function addParams($param, $value = null) {
        if (func_num_args() === 2) {
            $param = [$param => $value];
        }

        $this->getParameterManager()->add($param);
        return $this;
    }

/**
 * Clear.
 *
 * @param string|array $param Null to get, string/array to set
 * @param mixed $value Parameter value to set
 * @return $this|array
 */
    protected function _clearClause($clause) {
        $builder = $this->_loadBuilder();
        switch ($clause) {
            case 'where':
                $builder->resetWhere();
                break;
            case 'groupBy':
                $builder->resetGroupBy();
                break;
            case 'having':
                $builder->resetHaving();
                break;
            case 'orderBy':
                $builder->resetOrderBy();
                break;
            case 'select':
                $this->_dbalSetPrivate($builder, 'select', []);
                $this->_dbalSetPrivate($builder, 'sql', null);
                break;
            case 'from':
                $this->_dbalSetPrivate($builder, 'from', []);
                $this->_dbalSetPrivate($builder, 'join', []);
                $this->_dbalSetPrivate($builder, 'sql', null);
                break;
            case 'values':
                $this->_dbalSetPrivate($builder, 'values', []);
                $this->_dbalSetPrivate($builder, 'sql', null);
                break;
            default:
                if (method_exists($builder, 'resetQueryPart')) {
                    $builder->resetQueryPart($clause);
                    break;
                }
                throw new BadMethodCallException('Cannot reset query clause: ' . $clause);
        }
        $this->getParameterManager()->clear($clause);
    }

/**
 * @param \Doctrine\DBAL\Query\QueryBuilder $object
 */
    private function _dbalGetPrivate(object $object, string $property): mixed {
        $ref = new ReflectionProperty($object, $property);
        $ref->setAccessible(true);

        return $ref->getValue($object);
    }

/**
 * @param \Doctrine\DBAL\Query\QueryBuilder $object
 */
    private function _dbalSetPrivate(object $object, string $property, mixed $value): void {
        $ref = new ReflectionProperty($object, $property);
        $ref->setAccessible(true);
        $ref->setValue($object, $value);
    }

/**
 * Map Doctrine DBAL 4 From value objects to legacy array shape.
 *
 * @param list<\Doctrine\DBAL\Query\From> $fromList
 * @return array<int, array{table: string, alias: ?string}>
 */
    private function _dbalMapFromParts(array $fromList): array {
        $out = [];
        foreach ($fromList as $from) {
            $out[] = ['table' => $from->table, 'alias' => $from->alias];
        }

        return $out;
    }

/**
 * Legacy JOIN map compatible with historical getQueryPart('join') consumers.
 *
 * @param array<string, list<\Doctrine\DBAL\Query\Join>> $joinByAlias
 * @return array<string, list<array{joinType: string, joinTable: string, joinAlias: string, joinCondition: ?string}>>
 */
    private function _dbalLegacyJoinMap(array $joinByAlias): array {
        $legacy = [];
        foreach ($joinByAlias as $parentAlias => $joins) {
            foreach ($joins as $j) {
                $legacy[$parentAlias][] = [
                    'joinType' => strtolower($j->type),
                    'joinTable' => $j->table,
                    'joinAlias' => $j->alias,
                    'joinCondition' => $j->condition,
                ];
            }
        }

        return $legacy;
    }

/**
 * Read query parts in shapes similar to Doctrine DBAL 2/3 QueryBuilder getters.
 *
 * @param \Doctrine\DBAL\Query\QueryBuilder $qb
 * @return array<string, mixed>|mixed
 */
    private function _dbalGetQueryPart(QueryBuilder $qb, ?string $clause = null) {
        if ($clause === null) {
            return [
                'select' => $this->_dbalGetPrivate($qb, 'select'),
                'from' => $this->_dbalMapFromParts($this->_dbalGetPrivate($qb, 'from')),
                'join' => $this->_dbalLegacyJoinMap($this->_dbalGetPrivate($qb, 'join')),
                'where' => $this->_dbalStringifyPredicate($this->_dbalGetPrivate($qb, 'where')),
                'groupBy' => $this->_dbalGetPrivate($qb, 'groupBy'),
                'having' => $this->_dbalStringifyPredicate($this->_dbalGetPrivate($qb, 'having')),
                'orderBy' => $this->_dbalGetPrivate($qb, 'orderBy'),
                'set' => $this->_dbalGetPrivate($qb, 'set'),
                'values' => $this->_dbalGetPrivate($qb, 'values'),
            ];
        }

        return match ($clause) {
            'select' => $this->_dbalGetPrivate($qb, 'select'),
            'from' => $this->_dbalMapFromParts($this->_dbalGetPrivate($qb, 'from')),
            'join' => $this->_dbalLegacyJoinMap($this->_dbalGetPrivate($qb, 'join')),
            'where' => $this->_dbalStringifyPredicate($this->_dbalGetPrivate($qb, 'where')),
            'groupBy' => $this->_dbalGetPrivate($qb, 'groupBy'),
            'having' => $this->_dbalStringifyPredicate($this->_dbalGetPrivate($qb, 'having')),
            'orderBy' => $this->_dbalGetPrivate($qb, 'orderBy'),
            'set' => $this->_dbalGetPrivate($qb, 'set'),
            'values' => $this->_dbalGetPrivate($qb, 'values'),
            default => method_exists($qb, 'getQueryPart')
                ? $qb->getQueryPart($clause)
                : throw new BadMethodCallException('Unsupported query part: ' . $clause),
        };
    }

    private function _dbalStringifyPredicate(mixed $predicate): string {
        if ($predicate === null) {
            return '';
        }

        return (string) $predicate;
    }

/**
 * Apply legacy QueryBuilder::add($clause, ...) behaviour on DBAL 4.
 *
 * @param \Doctrine\DBAL\Query\QueryBuilder $qb
 */
    private function _dbalAdd(QueryBuilder $qb, string $clause, mixed $sqlPart, bool $append): void {
        switch ($clause) {
            case 'select':
                $parts = (array)$sqlPart;
                if (!$append) {
                    if ($parts === []) {
                        $this->_dbalSetPrivate($qb, 'select', []);
                    } else {
                        $qb->select(...$parts);
                    }
                } elseif ($parts !== []) {
                    $qb->addSelect(...$parts);
                }
                break;
            case 'groupBy':
                $parts = (array)$sqlPart;
                if (!$append) {
                    if ($parts === []) {
                        $qb->resetGroupBy();
                    } else {
                        $qb->groupBy(...$parts);
                    }
                } elseif ($parts !== []) {
                    $qb->addGroupBy(...$parts);
                }
                break;
            case 'orderBy':
                $chunk = (string)$sqlPart;
                $current = $append ? $this->_dbalGetPrivate($qb, 'orderBy') : [];
                $current[] = $chunk;
                $this->_dbalSetPrivate($qb, 'orderBy', $current);
                break;
            case 'set':
                $assignment = (string)$sqlPart;
                $current = $append ? $this->_dbalGetPrivate($qb, 'set') : [];
                $current[] = $assignment;
                $this->_dbalSetPrivate($qb, 'set', $current);
                break;
            default:
                if (method_exists($qb, 'add')) {
                    $qb->add($clause, $sqlPart, $append);
                    break;
                }
                throw new BadMethodCallException('Unsupported generic query part: ' . $clause);
        }

        $this->_dbalSetPrivate($qb, 'sql', null);
    }

/**
 * Create a named parameter for given value.
 *
 * @param string|array $param Null to get, string/array to set
 * @return string
 */
    public function createNamedParameter($value) {
        return $this->_loadBuilder()->createNamedParameter($value);
    }

/**
 * Apply the options.
 *
 * @param array $options String/array to set
 * @return $this
 */
    public function applyOptions(array $options) {
        $valid = [
            'fields' => 'select',
            'conditions' => 'andWhere',
            'join' => 'join',
            'order' => 'order',
            'limit' => 'limit',
            'offset' => 'offset',
            'group' => 'group',
            'having' => 'andHaving',
            'contain' => 'contain',
            'page' => 'page',
        ];

        ksort($options);

        foreach ($options as $option => $values) {
            if (isset($valid[$option])) {
                $this->{$valid[$option]}($values);
            } else {
                $this->_options[$option] = $values;
            }
        }

        return $this;
    }

/**
 * Get current options.
 *
 * @return array Options
 */
    public function getOptions() {
        return $this->_options;
    }

/**
 * Get query aliases.
 *
 * @param string $tableName Null to get all, table name to get aliast
 * @return array|string Alias(es)
 */
    public function aliases($tableName = null) {
        if ($tableName === null) {
            return $this->_aliases;
        }
        return isset($this->_aliases[$tableName]) ? $this->_aliases[$tableName] : null;
    }

/**
 * Get aliased field for given table name or
 * extracts the table/alias from FROM clause.
 *
 * @param string $field Field name
 * @param string $table Table name/alias
 * @return string Aliased field
 */
    public function aliasField($field, $table = null) {
        if ($table === null) {
            [$alias] = array_values($this->_aliases);
        } else {
            $alias = $this->aliases($table);
        }

        if ($alias === null || strpos($field, '.') !== false) {
            return $field;
        }

        return $alias . '.' . $field;
    }

/**
 * Get query clause.
 *
 * @param string|null $clause Null to get all, part name to get it
 * @return array|string|int Part parameters
 */
    public function clause($clause = null) {
        $map = [
            'order' => 'orderBy'
        ];

        if ($clause !== null && isset($map[$clause])) {
            $clause = $map[$clause];
        }

        $builder = $this->_loadBuilder();

        return $this->_dbalGetQueryPart($builder, $clause);
    }

/**
 * SELECT parameter for Query Builder.
 *
 * @param array|string $conditions WHERE conditions
 * @return $this
 */
    public function select($select = null) {
        $builder = $this->_loadBuilder();
        if ($select === null) {
            return $this->_dbalGetQueryPart($builder, 'select');
        }

        $this->_clearClause('select');
        $select = is_array($select) ? $select : func_get_args();
        $parts = $this->_selectExpression($select);
        if ($parts !== []) {
            $builder->select(...$parts);
        }

        return $this;
    }

/**
 * Additional SELECT parameter for Query Builder.
 *
 * @param array|string $select SELECT Expression
 * @return $this
 */
    public function addSelect($select) {
        $select = is_array($select) ? $select : func_get_args();
        $parts = $this->_selectExpression($select);
        if ($parts !== []) {
            $this->_loadBuilder()->addSelect(...$parts);
        }
        return $this;
    }

/**
 * Prepare SELECT expression.
 *
 * @todo Class to handle the SELECT expressions
 *
 * @param array|string $fields SELECT fields
 * @return array SELECT Expression
 */
    protected function _selectExpression($selects) {
        foreach ($selects as $key => $select) {
            if ($select instanceof Query) {
                // SQL first: an ORM query only adds some parameters when it builds its SQL
                $sql = '(' . $select->sql() . ')';
                $this->getParameterManager()->add($select->params(), 'select');
                $select = $sql;
            } elseif ($select instanceof QueryExpression) {
                $select = $select->getSql();
            } elseif ($select instanceof FunctionExpression) {
                $this->getParameterManager()->add($select->getParams(), 'select');
                $select = $select->getSql();
            } elseif ($select instanceof Closure) {
                $select = $select($this);
            } elseif (!is_int($key) && is_string($select)) {
                // A string under a key is a column, never SQL: 'SUM(price)' was bound as a
                // value and selected the text "SUM(price)", and reading it as SQL would let
                // whatever reaches the value (a request field) into the query
                if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $select)) {
                    throw new InvalidArgumentException(sprintf(
                        'select(): "%s" under the alias "%s" is not a column name. Write an expression with its alias as one string, select([\'%s AS %s\']), or as a closure, select([\'%s\' => fn() => \'%s\'])',
                        $select, $key, $select, $key, $key, $select
                    ));
                }
                $select = $this->_quoteColumn($select);
            } elseif (!is_int($key)) {
                // a number, a boolean or null: a value
                $this->getParameterManager()->add($select, 'select');
                $select = '?';
            }
            if (!is_int($key)) {
                // The alias is written into the SQL: only a name
                if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', (string)$key)) {
                    throw new InvalidArgumentException(sprintf('select(): the alias "%s" is not a valid name (letters, digits and _)', $key));
                }
                $select .= ' AS ' . $this->_quoteColumn((string)$key);
            }

            $selects[$key] = $select;
        }
        return array_values($selects);
    }

/**
 * Whether the query is SELECT DISTINCT.
 *
 * @return bool
 */
    public function isDistinct(): bool {
        return (bool)$this->_dbalGetPrivate($this->_loadBuilder(), 'distinct');
    }

/**
 * Whether the query returns groups rather than rows (GROUP BY, HAVING or
 * DISTINCT): counting it needs a subquery.
 *
 * @return bool
 */
    public function isAggregated(): bool {
        return !empty($this->clause('groupBy')) || $this->clause('having') !== '' || $this->isDistinct();
    }

/**
 * Additional SELECT parameter for Query Builder.
 *
 * @param array|string $fields SELECT fields
 * @return $this
 */
    public function distinct() {
        if (!method_exists($this->_loadBuilder(), 'distinct')) {
            throw new BadMethodCallException('DISTINCT is not supported on Doctrine DBAL 2');
        }
        $this->_loadBuilder()->distinct();
        return $this;
    }

/**
 * Set/Get FROM parameter for Query Builder.
 *
 * @param string|\Nata\Database\Query $table Table name, or a query to use as a derived table
 * @param string $alias Table alias
 * @return $this|array
 */
    public function from($table = null, $alias = null) {
        if ($table === null) {
            return $this->_dbalMapFromParts($this->_dbalGetPrivate($this->_loadBuilder(), 'from'));
        }

        // Clear before adding, so a derived table's parameters are kept
        $this->_clearClause('from');

        if (is_string($table)) {
            $table = $this->_escapeReservedKeyword($table);
            $alias = $this->_escapeReservedKeyword($alias);
            $this->_aliases[$table] = $alias;
        } elseif ($table instanceof Query) {
            // SQL first: an ORM query only adds some parameters (e.g. matching)
            // when it builds its SQL
            $sql = '(' . $table->sql() . ')';
            $this->getParameterManager()->add($table->getParameterManager()->getPrepared(true), 'from');
            $table = $sql;
        }

        $this->_loadBuilder()->from($table, $alias);

        return $this;
    }

/**
 * Set FROM parameter for Query Builder.
 *
 * @param string $table Table name
 * @param string $alias Table alias
 * @return $this
 */
    public function addFrom($table, $alias = null) {
        $table = $this->_escapeReservedKeyword($table);
        $alias = $this->_escapeReservedKeyword($alias);
        $this->_aliases[$table] = $alias;
        $this->_loadBuilder()->from($table, $alias);
        return $this;
    }

/**
 * JOIN clause.
 *
 * ### Example
 *
 * ...
 *
 * $query
 *     ->from('users', 'u')
 *     ->join('comments', 'c', 'c.id = u.id');
 *
 * ...
 *
 * $query
 *     ->from('users', 'u')
 *     ->join([
 *        'table' => 'comments',
 *        'alias' => 'c',
 *        'conditions' => 'c.id = u.id',
 *        'type' => 'left'
 *     ]);
 *
 * ...
 *
 * @param string|array $table Table name to join
 * @param string $alias Table alias
 * @param string $conditions Join conditions
 * @param string $type Type of join
 * @return $this
 */
    public function join($table = null, $tableAlias = null, $conditions = null, $type = 'inner') {
        if (func_num_args() === 0) {
            return $this->_dbalLegacyJoinMap($this->_dbalGetPrivate($this->_loadBuilder(), 'join'));
        }

        $validTypes = ['inner', 'left', 'right'];
        if (!in_array($type, $validTypes)) {
            throw new InvalidArgumentException(sprintf(
                "Invalid JOIN type '%s'. Valid types: '%s'",
                $type,
                implode("', '", $validTypes)
            ));
        }

        $join = $table;
        if (!is_array($table)) {
            $join = [
                'table' => $table,
                'alias' => $tableAlias,
                'conditions' => $conditions
            ];
        }

        if (!isset($join['alias']) || empty($join['alias'])) {
            throw new InvalidArgumentException(sprintf(
                "JOIN of type '%s' on table '%s' without alias set.",
                $type,
                $join['table']
            ));
        }

        $fromMapped = $this->_dbalMapFromParts($this->_dbalGetPrivate($this->_loadBuilder(), 'from'));
        if ($fromMapped === []) {
            throw new InvalidArgumentException(sprintf(
                "Missing FROM clause for use on JOIN of type '%s' on table '%s'.",
                $type,
                $join['table']
            ));
        }

        $from = $fromMapped[0];
        if (!isset($from['alias']) || $from['alias'] === null || $from['alias'] === '') {
            throw new InvalidArgumentException(sprintf(
                "Missing FROM's table alias for use on JOIN of type '%s'.",
                $type,
                $join['table']
            ));
        }

        $expression = new QueryExpression($join['conditions'], 'AND', $this);

        $method = $type === 'left' ? 'leftJoin' : ($type === 'right' ? 'rightJoin' : 'innerJoin');
        $this->_loadBuilder()->{$method}($from['alias'], $join['table'], $join['alias'], $expression->getSql());

        $this->getParameterManager()->add($expression->getParams(), 'join');

        return $this;
    }

/**
 * Alias for 'join' method.
 *
 * @see \Nata\Database\Query::join()
 */
    public function innerJoin($table, $tableAlias = null, $conditions = null) {
        return $this->join($table, $tableAlias, $conditions);
    }

/**
 * Alias for left join type.
 *
 * @see \Nata\Database\Query::join()
 */
    public function leftJoin($table, $tableAlias = null, $conditions = []) {
        return $this->join($table, $tableAlias, $conditions, 'left');
    }

/**
 * Alias for right join type.
 *
 * @see \Nata\Database\Query::join()
 */
    public function rightJoin($table, $tableAlias = null, $conditions = []) {
        return $this->join($table, $tableAlias, $conditions, 'right');
    }

/**
 * Adds WHERE conditions with AND, KEEPING the conditions the query already has.
 *
 * What to expect:
 * - where() never removes conditions. Each call narrows the query: conditions set earlier
 *   (the `conditions` option of find(), custom finders, contain() callbacks, permission or
 *   account scopes) keep applying. where() and andWhere() are the same operation.
 * - Same as Laravel and CakePHP. Different from Doctrine DBAL, whose where() replaces.
 * - Before NataPHP 1.2.0 where() replaced the existing conditions. Code that relied on
 *   that to reset a query must now call clearWhere() first.
 * - An empty array (or null) adds nothing and does not clear the conditions.
 *
 * To start over on purpose, call clearWhere() first, so the reset is visible to whoever
 * reads the code: `$query->clearWhere()->where([...])`.
 *
 * ```
 * $query->where(['account_id' => 1]);
 * $query->where(['active' => 1]);       // WHERE (account_id = 1) AND (active = 1)
 *
 * $query->clearWhere()->where(['id' => 5]);  // WHERE id = 5
 * ```
 *
 * Called without arguments, returns the current WHERE part and changes nothing.
 *
 * @param array|string $conditions WHERE conditions; array entries are joined with AND
 * @return $this|mixed $this when adding, the current WHERE part when called without arguments
 * @see \Nata\Database\Query::clearWhere()
 * @see \Nata\Database\Query::orWhere()
 */
    public function where($conditions = null) {
        if (func_num_args() === 0) {
            return $this->_dbalGetQueryPart($this->_loadBuilder(), 'where');
        }

        return $this->andWhere($conditions);
    }

/**
 * Adds WHERE conditions with AND, keeping the conditions the query already has.
 *
 * Same as where() with arguments: existing conditions always still apply.
 *
 * ```
 * $query->where(['account_id' => 1])
 *     ->andWhere(['active' => 1]);     // WHERE (account_id = 1) AND (active = 1)
 * ```
 *
 * @param array|string $conditions WHERE conditions; array entries are joined with AND
 * @return $this
 * @see \Nata\Database\Query::where()
 */
    public function andWhere($conditions) {
        $expr = new QueryExpression($conditions, 'AND', $this);
        if ($sql = $expr->getSql()) {
            $this->_loadBuilder()->andWhere($sql);
            $this->getParameterManager()->add($expr->getParams(), 'where');
        }

        if (is_string($conditions)) {
            $this->getParameterManager()->reserveFor($conditions, 'where');
        }

        return $this;
    }

/**
 * Adds WHERE conditions with OR against ALL the conditions the query already has.
 *
 * The result is `(existing conditions) OR (new conditions)`, so rows matching the new
 * conditions are returned even when they fail the existing ones. On a query with
 * permission or scope filters this bypasses them:
 *
 * ```
 * $query->where(['account_id' => 1])
 *     ->orWhere(['status' => 'public']);
 * // WHERE (account_id = 1) OR (status = 'public')
 * // -> public rows of EVERY account
 * ```
 *
 * To express "existing conditions AND (a OR b)", add the OR group with andWhere() instead,
 * so the existing conditions keep applying to every row.
 *
 * The entries of an array are joined with AND: the array is one alternative,
 * `(existing) OR (a AND b)`. This differs from Laravel, where orWhere([...]) joins the
 * entries with OR. For "a OR b" use `['OR' => ['a' => 1, 'b' => 2]]`.
 *
 * @param array|string $conditions WHERE conditions; array entries are joined with AND
 * @return $this
 * @see \Nata\Database\Query::andWhere()
 */
    public function orWhere($conditions) {
        $expr = new QueryExpression($conditions, 'AND', $this);
        if ($sql = $expr->getSql()) {
            $this->_loadBuilder()->orWhere($sql);
            $this->getParameterManager()->add($expr->getParams(), 'where');
        }

        if (is_string($conditions)) {
            $this->getParameterManager()->reserveFor($conditions, 'where');
        }

        return $this;
    }

/**
 * Removes every WHERE condition from the query, together with its bound parameters.
 *
 * This also removes conditions added by other code before this call, such as permission
 * or scope filters set by a finder or a beforeFind callback. Use it only when the query
 * must really start over. where() never removes conditions, so this is the only way to
 * reset them.
 *
 * ```
 * $query->clearWhere()->where(['id' => $id]);  // explicit: previous conditions dropped
 * ```
 *
 * @return $this
 * @see \Nata\Database\Query::andWhere()
 */
    public function clearWhere() {
        $this->_clearClause('where');
        return $this;
    }

/**
 * Adds HAVING conditions with AND, KEEPING the conditions the query already has.
 *
 * Same as where() for WHERE: having() never removes conditions, each call narrows the
 * query, and having() and andHaving() are the same operation. An empty array (or null)
 * adds nothing and does not clear. Before NataPHP 1.2.0 having() replaced the existing
 * conditions; to start over on purpose, call clearHaving() first:
 * `$query->clearHaving()->having([...])`.
 *
 * Called without arguments, returns the current HAVING part and changes nothing.
 *
 * @param array|string $conditions HAVING conditions; array entries are joined with AND
 * @return $this|mixed $this when adding, the current HAVING part when called without arguments
 * @see \Nata\Database\Query::clearHaving()
 * @see \Nata\Database\Query::orHaving()
 */
    public function having($conditions = null) {
        if (func_num_args() === 0) {
            return $this->_dbalGetQueryPart($this->_loadBuilder(), 'having');
        }

        return $this->andHaving($conditions);
    }

/**
 * Adds HAVING conditions with AND, keeping the conditions the query already has.
 *
 * Same as having() with arguments.
 *
 * @param array|string $conditions HAVING conditions; array entries are joined with AND
 * @return $this
 * @see \Nata\Database\Query::having()
 */
    public function andHaving($conditions) {
        if (is_string($conditions)) {
            $this->getParameterManager()->reserveFor($conditions, 'having');
        }
        $expr = new QueryExpression($conditions, 'AND', $this);
        if ($sql = $expr->getSql()) {
            $this->_loadBuilder()->andHaving($sql);
            $this->getParameterManager()->add($expr->getParams(), 'having');
        }
        return $this;
    }

/**
 * Removes every HAVING condition from the query, together with its bound parameters.
 *
 * This also removes conditions added by other code before this call. Use it only when the
 * query must really start over; to add a condition to the existing ones, use andHaving().
 *
 * @return $this
 * @see \Nata\Database\Query::andHaving()
 */
    public function clearHaving() {
        $this->_clearClause('having');
        return $this;
    }

/**
 * Adds HAVING conditions with OR against ALL the conditions the query already has.
 *
 * The result is `(existing conditions) OR (new conditions)`, so groups matching the new
 * conditions are returned even when they fail the existing ones. To express
 * "existing conditions AND (a OR b)", add the OR group with andHaving() instead.
 *
 * Like orWhere(), the entries of an array are joined with AND: the array is one
 * alternative, `(existing) OR (a AND b)`. For "a OR b" use `['OR' => [...]]`.
 *
 * @param array|string $conditions HAVING conditions; array entries are joined with AND
 * @return $this
 * @see \Nata\Database\Query::andHaving()
 */
    public function orHaving($conditions) {
        if (is_string($conditions)) {
            $this->getParameterManager()->reserveFor($conditions, 'having');
        }

        $expr = new QueryExpression($conditions, 'AND', $this);
        if ($sql = $expr->getSql()) {
            $this->_loadBuilder()->orHaving($sql);
            $this->getParameterManager()->add($expr->getParams(), 'having');
        }
        return $this;
    }

/**
 * GROUP BY parameter alias for Query Builder.
 *
 * @param string|array $fields Field(s) name
 * @return $this
 */
    public function groupBy($fields = null) {
        if ($fields === null) {
            return $this->_dbalGetQueryPart($this->_loadBuilder(), 'groupBy');
        }

        $this->_clearClause('groupBy');

        $fields = is_array($fields) ? $fields : func_get_args();
        if ($fields !== []) {
            $this->_loadBuilder()->groupBy(...$fields);
        }

        return $this;
    }

/**
 * Add GROUP BY parameter alias for Query Builder
 * It works differenty from 'orderBy'
 * This method accepts and array of parameters, if so, it will use the 'addOrderBy'
 *
 * @param string|array $fields Array of parameters or field name
 * @return $this
 */
    public function addGroupBy($fields) {
        $fields = is_array($fields) ? $fields : func_get_args();
        if ($fields !== []) {
            $this->_loadBuilder()->addGroupBy(...$fields);
        }
        return $this;
    }

/**
 * ORDER BY parameter alias for Query Builder.
 *
 * Note that this method will clear previous conditions. If you would
 * like to add conditions, use 'addOrder' method.
 *
 * ## Examples
 *
 *  // Both examples are equivalent
 *  $query->order('email', 'desc');
 *  $query->order(['email' => 'desc']);
 *
 *  // Passing an array of ORDER BY conditions
 *  $query->order([
 *      'email' => 'desc',
 *      'name' => 'desc'
 *  ]);
 *
 *  // Using FIELD() function by passing the values
 *  $query->order([
 *      'email' => ['cool@email.pt', 'another@email.pt']
 *  ], 'asc');
 *
 * @param string|array $fields Array of parameters or field name
 * @param string $sort Optionally set the sort order (ASC or DESC)
 * @return $this
 */
    public function order($fields = null, $sort = 'ASC') {
        if (func_num_args() === 0) {
            return $this->_dbalGetQueryPart($this->_loadBuilder(), 'orderBy');
        }

        if ($fields === null || $fields === false) {
            $this->_clearClause('orderBy');
            return $this;
        }

        return $this->_orderBy($fields, $sort, false);
    }

/**
 * Alias of 'orderBy' method.
 *
 * @see \Nata\ORM\Query::orderBy()
 * @return $this
 */
    public function addOrder($fields = null, $sort = 'ASC') {
        return $this->_orderBy($fields, $sort, true);
    }

/**
 * ORDER BY FIELD convenience method.
 *
 * @param string|array $fieldName Field name to order by
 * @param string $sort Optionally set the sort order (ASC or DESC)
 * @return $this
 */
    public function orderByField($fieldName, $values, $sort = 'ASC') {
        return $this->_orderBy([
            $fieldName => $values
        ], $sort, true);
    }

/**
 * @see \Nata\ORM\Query::orderByField()
 */
    public function addOrderByField($fieldName, $values, $sort = 'ASC') {
        return $this->_orderBy([
            $fieldName => $values
        ], $sort, true);
    }

/**
 * ORDER BY parameter alias for Query Builder
 * It works differenty from 'orderBy'
 * This method accepts and array of parameters, of so, it will use the 'addOrderBy'
 *
 * @param string|array $fields Array of parameters or field name
 * @param string $sort Optionally set the sort order (ASC or DESC)
 * @return $this
 */
    private function _orderBy($fields, $sort, $append = false) {
        if ($append === false) {
            $this->_clearClause('orderBy');
        }

        if (!empty($fields)) {
            // order($func->sum('total'), 'DESC'), or [$expr, 'Orders.id' => 'ASC']
            if ($fields instanceof FunctionExpression) {
                $fields = [$fields];
            } elseif (!is_array($fields)) {
                $fields = [$fields => $sort];
            }

            foreach ($fields as $field => $direction) {
                $order = null;
                if (is_int($field) && $direction instanceof FunctionExpression) {
                    $sort = strtoupper($sort);
                    if (!in_array($sort, ['ASC', 'DESC'], true)) {
                        throw new InvalidArgumentException(sprintf('order(): "%s" is not ASC or DESC', $sort));
                    }
                    $this->getParameterManager()->add($direction->getParams(), 'orderBy');
                    $order = $direction->getSql() . ' ' . $sort;
                } elseif (is_int($field)) {
                    $order = $direction;
                } elseif (is_array($direction)) {
                    $field = $this->_orderByField($field, $direction);
                    $direction = $sort;
                }

                if ($order === null) {
                    $direction = strtoupper($direction);
                    if (!in_array($direction, ['ASC', 'DESC'], true)) {
                        continue;
                    }
                    $order = $this->_quoteColumn($field) . ' ' . $direction;
                }

                $qb = $this->_loadBuilder();
                $current = $this->_dbalGetPrivate($qb, 'orderBy');
                $current[] = $order;
                $this->_dbalSetPrivate($qb, 'orderBy', $current);
                $this->_dbalSetPrivate($qb, 'sql', null);
            }

        }

        return $this;
    }

/**
 * Set ORDER BY clause and respective fields.
 *
 * @param array $orderBy ORDER BY expressions
 * @return string FIELD SQL part for ORDER BY
 */
    protected function _orderByField($field, $values, $method = '') {
        if (empty($values)) {
            throw new InvalidArgumentException(sprintf(
                'Missing values for order.',
                $method
            ));
        }

        // FIELD() of MySQL, written for every database: the position of the value
        // in the list, 0 for a value not in it
        $values = array_values((array)$values);
        $sql = 'CASE ' . $this->_quoteColumn($field);
        foreach (array_keys($values) as $position) {
            $sql .= ' WHEN ? THEN ' . ($position + 1);
        }
        $sql .= ' ELSE 0 END';

        $this->getParameterManager()->add($values, 'orderBy');

        return $sql;
    }

/**
 * LIMIT parameter alias for Query Builder 'setMaxResults'
 * It's possible to set the offset also in this method
 *
 * @param int $limit If this argument is empty, $offset becomes $limit
 * @return $this
 */
    public function limit(?int $limit = null) {
        if (func_num_args() === 0) {
            return $this->_loadBuilder()->getMaxResults();
        }

        $this->_loadBuilder()->setMaxResults((is_numeric($limit) ? $limit : null));

        return $this;
    }

/**
 * Get/set OFFSET.
 *
 * @param int $offset Results offset
 * @return $this
 */
    public function offset(int $offset = 0) {
        if (func_num_args() === 0) {
            return $this->_loadBuilder()->getFirstResult();
        }
        $this->_loadBuilder()->setFirstResult((is_numeric($offset) ? $offset : 0));
        return $this;
    }

/**
 * UPSERT query.
 *
 * @param string $table Table name
 * @param string $alias Table alias
 * @return Upsert
 */
    public function upsert($table, $alias = null): Upsert {
        if ($this->_driverName === null) {
            $driver = $this->_connection->getDoctrineConnection()->getParams()['driver'] ?? null;
            [$d, $name] = explode('_', $driver);
            $this->_driverName = ucfirst($name);
        }

        $className = App::className($this->_driverName, 'Database/Query/Upsert');
        if (!$className) {
            throw new DatabaseException("Upsert it's not supported.");
        }

        return new $className($this->_connection, $this->getParameterManager(), $this->_connection->schema(), $table, $alias);
    }

/**
 * UPDATE query.
 *
 * @param string $table Table name
 * @param string $alias Table alias
 * @return $this
 */
    public function update($table = null, $alias = null) {
        $this->_type = 2;
        $tableSpec = $table;
        if ($table !== null && $alias !== null && $alias !== '') {
            // With AS: SQLite accepts an alias in UPDATE only after AS, MySQL and PostgreSQL either way
            $tableSpec = $table . ' AS ' . $alias;
        }
        $this->_loadBuilder()->update((string)$tableSpec);
        return $this;
    }

/**
 * INSERT query.
 *
 * @param string $table Table name
 * @param string $alias Table alias
 * @return $this
 */
    public function insert($table = null, $alias = null) {
        $this->_type = 3;
        $tableSpec = (string)$table;
        if ($alias !== null && $alias !== '') {
            $tableSpec = $table . ' ' . $alias;
        }
        $this->_loadBuilder()->insert($tableSpec);
        return $this;
    }

/**
 * DELETE query.
 *
 * @param string $table Table name
 * @return $this
 */
    public function delete($table = null) {
        $this->_type = 1;
        $this->_loadBuilder()->delete($table);
        return $this;
    }

/**
 * Set SET values.
 *
 * @param string|array $field Field name or array of values
 * @param string $value Field value to update
 * @return $this
 */
    public function set($fields = null, $value = null) {
        $builder = $this->_loadBuilder();
        if ($fields === null) {
            return $this->_dbalGetQueryPart($builder, 'set');
        }

        if (is_string($fields)) {
            $fields = [$fields => $value];
        }

        foreach ($fields as $field => $value) {
            $comp = new Comparison($this->_quoteColumn($field), $value, Comparison::EQ, null, Comparison::SET);
            $sql = $comp->getSql();
            $this->_dbalAdd($builder, 'set', $sql, true);
            $this->getParameterManager()->add($comp->getParams(), 'set');
        }

        return $this;
    }

/**
 * Set VALUES values.
 *
 * @param string|array $field Field name or array of values
 * @param string $value Field value
 * @return $this
 */
    public function values($fields = null, $value = null) {
        if ($fields === null) {
            return $this->_dbalGetQueryPart($this->_loadBuilder(), 'values');
        }

        $this->_clearClause('values');

        return $this->_values($fields, $value, false);
    }

/**
 * Set VALUES values for INSERT query.
 *
 * @param string|array $field Field name or array of values
 * @param string $value Field value to update
 * @return $this
 */
    public function addValues($fields, $value = null) {
        return $this->_values($fields, $value, true);
    }

/**
 * Set VALUES key/value pair values.
 *
 * @param string|array $field Field name or array of values
 * @param string $value Field value
 * @return $this
 */
    protected function _values($field, $value, $append = false) {
        if (!is_array($field)) {
            $field = [$field => $value];
        }

        foreach ($field as $fieldName => $value) {
            if (is_int($fieldName)) {
                continue;
            }

            $this->_loadBuilder()->setValue($this->_quoteColumn($fieldName), '?');
            $this->getParameterManager()->add($value, 'values');
        }

        return $this;
    }

/**
 * Makes the necessary calculations for OFFSET and LIMIT for given page.
 *
 * @param int $num Page number.
 * @param int $limit Number of results per page.
 * @return $this
 */
    public function page($num, $limit = null) {
        if ($limit !== null) {
            $this->limit($limit);
        }

        $limit = $this->limit();
        if ($limit === null) {
            $limit = 20;
            $this->limit($limit);
        }

        $num = (int)$num;
        if (empty($num)) {
            $num = 1;
        }

        $offset = ($num - 1) * $limit;
        if (PHP_INT_MAX <= $offset) {
            $offset = PHP_INT_MAX;
        }

        $this->offset((int)$offset);

        return $this;
    }

/**
 * Either appends to or replaces a single, generic query part.
 *
 * The available parts are: 'select', 'from', 'set', 'where',
 * 'groupBy', 'having' and 'orderBy'.
 *
 * @param string $clause Clause name
 * @param string $sqlPart SQL part
 * @param bool $append
 * @return $this Query builder instance.
 */
    public function add($clause, $sqlPart, $append = false) {
        $this->_dbalAdd($this->_loadBuilder(), $clause, $sqlPart, $append);
        return $this;
    }

/**
 * Get SQL query as string.
 *
 * @return string
 */
    public function sql() {
        if ($this->_sql !== null) {
            return $this->_sql;
        }
        return $this->_loadBuilder()->getSql();
    }

/**
 * Fetch single row/result.
 *
 * @return array First one row
 */
    public function fetch() {
        return $this->_connection
            ->getDoctrineConnection()
            ->fetchAssociative($this->sql(), $this->getParameterManager()->getPrepared(false));
    }

/**
 * Fetch column results.
 *
 * @return mixed Raw results
 */
    public function fetchColumn() {
        return $this->_connection
            ->getDoctrineConnection()
            ->fetchOne($this->sql(), $this->getParameterManager()->getPrepared(false));
    }

/**
 * Fetch all results.
 *
 * @return mixed Raw results
 */
    public function fetchAll() {
        return $this->execute();
    }

/**
 * Execute query.
 *
 * @param string $sql Valid SQL string
 * @param array $params SQL parameters
 * @return mixed SQL results
 */
    public function execute($sql = null, array $params = []) {
        if ($sql === null) {
            return $this->_executeBuildSql();
        }
        return $this->_connection
            ->getDoctrineConnection()
            ->executeQuery($sql, $params);
    }

/**
 * Execute query from the Querybuilder.
 *
 * @return mixed Raw results
 */
    protected function _executeBuildSql() {
        $sql = $this->sql();
        $parameters = $this->getParameterManager();

        if ($this->is('select')) {
            $params = $parameters->getPrepared();
            $types = $this->_parameterTypes($params);
            $stmt = $this->_connection->getDoctrineConnection()->prepare($sql);
            foreach ($params as $param => $value) {
                $stmt->bindValue($param, $value, $types[$param] ?? ParameterType::STRING);
            }
            return $stmt->executeQuery()->fetchAllAssociative();
        }

        $params = $parameters->getPrepared(true);
        return $this->_connection->executeQuery($sql, $params, $this->_parameterTypes($params))->rowCount();
    }

/**
 * The types the values are bound with.
 *
 * Every value is bound as text, except in SQLite, where an integer or a
 * boolean is bound as an integer: SQLite does not convert a text compared
 * with an expression that has no column type, so `COUNT(*) > '1'` was never
 * true. MySQL converts the text to the type of the other side; binding an
 * integer there would compare a text column as numbers instead ('01' = 1, and
 * no index).
 *
 * @param array $params Values.
 * @return array<int|string, \Doctrine\DBAL\ParameterType> Types by parameter key.
 */
    protected function _parameterTypes(array $params): array {
        if (!($this->_connection->getDoctrineConnection()->getDatabasePlatform() instanceof SQLitePlatform)) {
            return [];
        }
        $types = [];
        foreach ($params as $key => $value) {
            if (is_int($value) || is_bool($value)) {
                $types[$key] = ParameterType::INTEGER;
            }
        }
        return $types;
    }

/**
 * Escape reserved keyword.
 *
 * @param string $keyword Keyword to escape
 * @return string Escaped keyword
 */
    public function _escapeReservedKeyword(string $keyword): string {
        if ($keyword && $keyword !== '*') {
            $platform = $this->getConnection()->getDatabasePlatform();
            if ($platform->getReservedKeywordsList()->isKeyword($keyword)) {
                $keyword = $platform->quoteIdentifier($keyword);
            }
        }
        return $keyword;
    }

/**
 * Quote a column name, always, when it is a plain identifier.
 *
 * `column` and `Alias.column` are quoted part by part (`Alias`.`column`);
 * anything else (an expression, a function call, `*`, a name already quoted)
 * is returned as given. Columns are quoted whether or not they are reserved,
 * because the reserved word lists do not cover every server: MariaDB reserves
 * PORTION, MySQL does not, and Doctrine's lists know neither, so a column
 * named `portion` broke every query on MariaDB that named it.
 *
 * @param string $column Column name, optionally prefixed by a table alias.
 * @param \Doctrine\DBAL\Platforms\AbstractPlatform|null $platform Platform whose quote character is used; backticks when null.
 * @return string Quoted column, or the input unchanged when it is not a plain identifier.
 */
    public static function quoteColumn(string $column, ?AbstractPlatform $platform = null): string {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)?$/', $column)) {
            return $column;
        }

        $parts = explode('.', $column);
        foreach ($parts as $index => $part) {
            $parts[$index] = $platform ? $platform->quoteSingleIdentifier($part) : '`' . $part . '`';
        }

        return implode('.', $parts);
    }

/**
 * Quote a column name with this query's platform.
 *
 * @param string $column Column name, optionally prefixed by a table alias.
 * @return string Quoted column, or the input unchanged when it is not a plain identifier.
 */
    public function _quoteColumn(string $column): string {
        return static::quoteColumn($column, $this->getConnection()->getDatabasePlatform());
    }

/**
 * Generate runtime cache key.
 *
 * @param string $sql SQL query
 * @param array $params SQL parameters
 * @return string Cache key
 */
    protected function _generateCacheKey($sql, $params): string {
        return md5($sql . implode('', $params));
    }

/**
 * Runtime cache.
 *
 * @param string $key Cache key
 * @param array $results Cache results
 * @return mixed Cache results
 */
    protected function _runtimeCache(string $key, ?array $results = null) {
        return $results;

        $realAuthUser = Registry::get('realAuthUser');
        if (!$realAuthUser || !$realAuthUser->is_developer) {
            return $results;
        }

        $request = Router::getRequest(true);
        if (!$request || !$request->query('debug')) {
            return $results;
        }

        if ($results === null) {
            return static::$_runtimeCache[$key] ?? null;
        }
        return static::$_runtimeCache[$key] = $results;
    }

/**
 * Get/Set connection instance.
 *
 * @return QueryBuilder
 */
    protected function _loadBuilder() {
        if ($this->_builder === null) {
            $this->_builder = new QueryBuilder($this->getConnection()->getDoctrineConnection());
        }
        return $this->_builder;
    }

/**
 * Clone current instance.
 *
 * @return $this Current Instance
 */
    public function __clone() {
        $query = $this;
        $query->_builder = clone $this->_loadBuilder();
        $query->_parameterManager = clone $this->getParameterManager();
        return $query;
    }

/**
 * __toString.
 *
 * @return string
 */
    public function __toString() {
        return $this->sql();
    }

/**
 * __debugInfo.
 *
 * @return array
 */
    public function __debugInfo() {
        return [
            'sql' => $this->sql(),
            'params' => $this->params()
        ];
    }

}
