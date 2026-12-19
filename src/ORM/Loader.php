<?php
/**
 * NataPHP Framework
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * Copyright (c) Cake Software Foundation, Inc. (http://cakefoundation.org)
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

namespace Nata\ORM;

use Closure;
use Nata\Database\Query\QueryExpression;
use Nata\ORM\Entity;
use Nata\Utility\Hash;

/**
 * Base class for Lazy/Eager data loading from associations.
 */
class Loader {

/**
 * Table instance.
 *
 * @var \Nata\ORM\Table
 */
protected $_table;

/**
 * Array of matching associations map.
 *
 * @var array
 */
    protected $_containments = [];

/**
 * Array of matching associations map.
 *
 * @var array
 */
    protected $_matchings = [];

/**
 * Associations joined to the query, by alias: the JOIN type and the extra
 * conditions of innerJoinWith() and leftJoinWith().
 *
 * @var array
 */
    protected $_joins = [];

/**
 * Table instance.
 *
 * @var \Nata\ORM\Table
 */
    protected $_defaultOptions = [
        'associations' => [],
        'builder' => null,
        'entity' => null,
        'target' => null,
        'preventBuilding' => false,
        '_normalized' => true
    ];

/**
 * Table instance.
 *
 * @var \Nata\ORM\Table
 */
    protected $_normalized = [
        '_containments' => null,
        '_matchings' => null
    ];

/**
 * Raw parent rows of the query being prepared.
 * Used to batch-load contained associations with a single IN() query
 * instead of one query per parent row.
 *
 * @var array
 */
    protected $_parentRows = [];

/**
 * Batch results per containment alias.
 * Each entry is the array returned by Association::eagerLoad(), or null
 * when that association cannot be batched (per-row fallback).
 *
 * @var array
 */
    protected $_batches = [];


/**
 * Constructor.
 *
 * @param \Nata\ORM\Table Instance
 * @return void
 */
    public function __construct(Table $table) {
        $this->_table = $table;
    }

/**
 * Load assocations.
 *
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return \Nata\ORM\EagerLoader|array
 */
    public function contain($associations = null, callable|Entity|null $builder = null) {
        return $this->_mergeContain($associations, $builder);
    }

/**
 * Prevent buildContainQuery() from being called when doing a simple COUNT().
 *
 * Calling buildContainQuery() automatically is useful because it selects the foreign field everytime
 * a contain association is added, allowing to have the foreign_key field value available to
 * load the respective association entity.
 *
 * If not, it will add the foreign key field to the query,
 * triggering a MySQL sql_mode=only_full_group_by error.
 */
    public function preventQueryBuilding() {
        $this->_defaultOptions['preventBuilding'] = true;
    }

/**
 * Return query results that match this assocations.
 *
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return \Nata\ORM\EagerLoader|array
 */
    public function matching($associations = null, callable|Entity|null $builder = null) {
        return $this->_mergeMatching(__FUNCTION__, $associations, $builder, false);
    }

/**
 * Return query results that match this assocations.
 *
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return \Nata\ORM\EagerLoader|array
 */
    public function orMatching($associations = null, callable|Entity|null $builder = null) {
        return $this->_mergeMatching('matching', $associations, $builder, false, 'or');
    }

/**
 * Return query results that don't match this assocations.
 *
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return \Nata\ORM\EagerLoader|array
 */
    public function notMatching($associations = null, callable|Entity|null $builder = null) {
        return $this->_mergeMatching(__FUNCTION__, $associations, $builder, true);
    }

/**
 * Return query results that don't match this assocations.
 *
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return \Nata\ORM\EagerLoader|array
 */
    public function orNotMatching($associations = null, callable|Entity|null $builder = null) {
        return $this->_mergeMatching('notMatching', $associations, $builder, true, 'or');
    }

/**
 * Return query results that don't match this assocations.
 *
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return \Nata\ORM\Loader|array
 */
    private function _mergeContain($associations, $builder = null) {
        if ($associations === null) {
            return $this->_containments;
        }

        $associations = $this->_merge($associations, $builder);

        $this->_containments = array_merge($this->_containments, $associations);
    }

/**
 * Return query results that don't match this assocations.
 *
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return \Nata\ORM\EagerLoader|array
 */
    private function _mergeMatching($type, $associations, $builder = null, $negation = false, $conjunction = 'and') {
        if ($associations === null) {
            return $this->_matchings;
        }

        if (empty($associations)) {
            return;
        }

        $associations = $this->_merge($associations, $builder);

        $matching = [
            'type' => $type,
            'associations' => $associations,
            'method' => $conjunction . 'Where',
            'negation' => $negation
        ];

        $this->_matchings = array_merge($this->_matchings, [$matching]);
    }

/**
 * Return query results that don't match this assocations.
 *
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return \Nata\ORM\EagerLoader|array
 */
    private function _merge($associations, $builder = null) {
        if (!is_array($associations) && !empty($associations)) {
            $config = ['builder' => $builder];
            if ($builder instanceof Entity) {
                $config = ['entity' => $builder];
            }

            $config += $this->_defaultOptions;

            $associations = [$associations => $config];
        } elseif (is_array($associations)) {
            $associations = $this->_flatten($associations);
        }
        return $associations;
    }

/**
 * Nested associations in dot notation: ['Dishes' => ['DishPortions']]
 * becomes ['Dishes' => [], 'Dishes.DishPortions' => []]. Only the dot
 * notation was understood: the nested list was read as the options of the
 * association, so nothing under it was loaded, without an error.
 *
 * In the array of an association, a list entry ('DishPortions') or a key
 * that starts with a capital letter ('DishPortions' => [...]) is an
 * association; the other keys (builder, entity, target...) are its options.
 * At the top level, 'OR' and 'AND' are groups for matching(), whose
 * contents are flattened on their own.
 *
 * @param array $associations Associations, as given to contain()
 * @param string $prefix Path of the parent association, with the dot
 * @return array
 */
    private function _flatten(array $associations, string $prefix = '') {
        $flat = [];
        foreach ($associations as $alias => $value) {
            if (is_int($alias)) {
                if ($prefix === '') {
                    $flat[] = $value;
                } else {
                    $flat[$prefix . $value] = [];
                }
                continue;
            }

            if (!is_array($value)) {
                $flat[$prefix . $alias] = $value;
                continue;
            }

            // matching(['OR' => ['Posts', 'Comments']]): a group of
            // associations joined by OR/AND, not an association named "OR"
            if ($prefix === '' && in_array(strtoupper($alias), ['OR', 'AND'], true)) {
                $flat[$alias] = $this->_flatten($value);
                continue;
            }

            $options = $nested = [];
            foreach ($value as $key => $item) {
                $isAssociation = is_int($key)
                    ? is_string($item)
                    : !array_key_exists($key, $this->_defaultOptions) && ctype_upper(substr($key, 0, 1));
                if ($isAssociation) {
                    $nested[$key] = $item;
                } else {
                    $options[$key] = $item;
                }
            }

            $flat[$prefix . $alias] = $options;
            if ($nested) {
                $flat = array_merge($flat, $this->_flatten($nested, $prefix . $alias . '.'));
            }
        }
        return $flat;
    }

/**
 * Return query results that match this assocations.
 *
 * @param string $type Name of property
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return array|string
 */
    private function _getNormalized($type) {
        $type = '_' . $type;
        if ($this->_normalized[$type] === null) {
            $this->_normalized[$type] = $this->_normalizer($this->{$type});
        }
        return $this->_normalized[$type];
    }

/**
 * Return query results that match this associations.
 *
 * @param string $type Name of property
 * @param string|array $associations Associations
 * @param closure $builder Callable
 * @return array
 */
    private function _normalizer(array $associations) {
        if (empty($associations)) {
            return [];
        }

        $data = [];
        foreach ($associations as $alias => $association) {
            list($alias, $association) = $this->_normalizeAssociation($alias, $association, false);
            $data[$alias] = $association + $this->_defaultOptions;
        }
        return Hash::expand($data);
    }

/**
 * Return query results that match this associations.
 *
 * @param string $type Name of property
 * @param string|array $associations Associations
 * @return array
 */
    private function _normalizeAssociation($alias, $association, $expand = true) {
        if (is_int($alias)) {
            $alias = $association;
            $association = $this->_defaultOptions;
        }

        if (strpos($alias, '.') !== false) {
            $alias = str_replace('.', '.associations.', $alias);
        }

        if ($association instanceof Closure) {
            $association = ['builder' => $association];
        } elseif ($association instanceof Entity) {
            $association = ['entity' => $association];
        }

        $association += $this->_defaultOptions;

        if ($expand === true) {
            $association = Hash::expand([$alias => $association]);
            list($alias) = explode('.', $alias);
            $association = $association[$alias] + $this->_defaultOptions;
        }

        if (str_contains($alias, ':')) {
            [$alias, $association['target']] = splitter($alias, ':');
        }

        return [$alias, $association];
    }

/**
 * Set the raw parent rows of the query being prepared.
 *
 * The rows allow contained associations to be batch-loaded with a single
 * IN() query for the whole result set instead of one query per parent row.
 * Any previously memoized batches are discarded.
 *
 * @param array $parentRows Raw result rows as fetched from the database.
 * @return $this
 */
    public function parentRows(array $parentRows) {
        $this->_parentRows = $parentRows;
        $this->_batches = [];
        return $this;
    }

/**
 * Contain associations.
 *
 * Associations that support it are loaded in batch: the first prepared row
 * triggers one IN() query covering every parent row, and all rows are then
 * populated from the memoized batch. Associations that cannot be batched
 * (no parent rows available, per-association limit, unsupported type) keep
 * the per-row mapResult() behavior.
 *
 * @param \Nata\ORM\Entity|array $row Entity/row
 * @return \Nata\ORM\Entity|array
 */
    public function prepareResult($row) {
        $associations = $this->_table->associations();

        foreach (array_keys($this->_joins) as $alias) {
            $row = $associations->get($alias)->mapJoinedResult($row);
        }

        $containments = $this->_getNormalized('containments');
        foreach ($containments as $alias => $containment) {
            $association = $associations->get($alias);
            $containment = $containment + $this->_defaultOptions;

            $batch = $this->_getBatch($association, $alias, $containment);
            if ($batch !== null) {
                $row = $association->mapBatchedResult($row, $batch, $containment);
            } else {
                $row = $association->mapResult($row, $containment);
            }
        }

        // Every containment has a memoized batch verdict after the first
        // prepared row; the raw parent rows are dead weight from then on.
        if (!empty($this->_parentRows) && count($this->_batches) >= count($containments)) {
            $this->_parentRows = [];
        }

        return $row;
    }

/**
 * Get the memoized batch for an association, loading it on first request.
 *
 * Returns null when batching is not possible for this association, which
 * makes prepareResult() fall back to the per-row mapResult() path.
 *
 * @param Association $association Association instance.
 * @param string $alias Containment alias used as memoization key.
 * @param array $containment Normalized containment configuration.
 * @return array|null Batch data or null when not batchable.
 */
    private function _getBatch(Association $association, $alias, array $containment) {
        if (!array_key_exists($alias, $this->_batches)) {
            $this->_batches[$alias] = empty($this->_parentRows)
                ? null
                : $association->eagerLoad($this->_parentRows, $containment);
        }
        return $this->_batches[$alias];
    }

/**
 * Get results that match association conditions.
 *
 * @param \Nata\ORM\Query $query Query builder instance
 * @return \Nata\ORM\Query
 */
    public function buildContainQuery(Query $query) {
        if ($this->_defaultOptions['preventBuilding']) {
            return;
        }

        $associations = $this->_table->associations();

        foreach ($this->_getNormalized('containments') as $alias => $containment) {
            $set = $associations->get($alias)->buildQuery($query, $containment + $this->_defaultOptions);

            if ($set) {
                unset($this->_normalized['_containments'][$alias]);
            }

        }

    }

/**
 * Join a belongsTo or hasOne association to the query, to filter, sort or
 * select by its columns, and load it from the same query.
 *
 * @param string $alias Association name
 * @param array $conditions Extra conditions of the JOIN, as where() takes them
 * @param string $type `inner` or `left`
 * @return void
 * @throws \MissingAssociationException If there is no such association
 * @throws \LogicException If the association cannot be joined
 */
    public function joinWith(string $alias, array $conditions = [], string $type = 'inner') {
        $association = $this->_table->associations()->get($alias);
        $association->assertJoinable();
        $this->_joins[$alias] = ['type' => $type, 'conditions' => $conditions];
    }

/**
 * Associations joined with innerJoinWith() and leftJoinWith().
 *
 * @return array JOIN type and conditions, by association name
 */
    public function joins() {
        return $this->_joins;
    }

/**
 * Add the JOINs of the joined associations, and their columns when the
 * query selects the table's own columns by itself.
 *
 * @param \Nata\ORM\Query $query Query builder instance
 * @param bool $selectFields Whether to select the joined tables' columns
 * @return void
 */
    public function buildJoinQuery(Query $query, bool $selectFields) {
        $associations = $this->_table->associations();
        foreach ($this->_joins as $alias => $join) {
            $associations->get($alias)->joinQuery($query, $join['type'], $join['conditions'], $selectFields);
        }
    }

/**
 * Get results that match association conditions.
 *
 * @param \Nata\ORM\Query $query Query builder instance
 * @return \Nata\ORM\Query
 */
    public function buildMatchQuery(Query $query) {

        foreach ($this->_matchings as $index => $matching) {

            $expression = new QueryExpression();
            foreach ($matching['associations'] as $alias => $associations) {

                $conjunction = strtoupper($alias);
                if (in_array($conjunction, ['OR', 'AND'])) {
                    $conditions = $this->_getMatchingConditionsForExpression($query, $matching['type'], $associations);
                    if (empty($conditions)) {
                        continue;
                    }

                    $subExpression = new QueryExpression([$conjunction => $conditions], $conjunction);
                    $expression->add($subExpression);
                } else {
                    $conditions = $this->_getMatchingConditions($query, $matching['type'], $alias, $associations);
                    $expression->add($conditions);
                }

            }

            $query->{$matching['method']}($expression);

            unset($this->_matchings[$index]);
        }

        return $query;
    }

/**
 * Get expression operator and field.
 * If no operator will assume '='.
 *
 * @param string $field Field name with Operator
 * @return array Field name and Operator
 */
    protected function _getMatchingConditionsForExpression(Query $query, $type, $associations) {
        $conditions = [];
        foreach ($associations as $alias => $association) {
            $conditions[] = $this->_getMatchingConditions($query, $type, $alias, $association);
        }
        return $conditions;
    }

/**
 * Get expression operator and field.
 * If no operator will assume '='.
 *
 * @param string $field Field name with Operator
 * @return array Field name and Operator
 */
    protected function _getMatchingConditions(Query $query, $type, $alias, $containment) {
        [$alias, $containment] = $this->_normalizeAssociation($alias, $containment);
        return $this->_table->associations()->get($alias)->{$type}($query, $containment);
    }

}
