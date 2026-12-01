<?php
/**
 * NATAPHP – a nested OR/AND is wrapped in parentheses whenever it joins more than one condition.
 */

namespace Nata\Test\Database;

use Nata\Database\Connection;
use Nata\Database\Query;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * A nested 'OR' was wrapped only when it had more than one parameter, so
 * `'OR' => ['valid_to IS' => null, 'valid_to >=' => $date]` (one parameter)
 * gave "a = ? AND valid_to IS NULL OR valid_to >= ?", which matched rows
 * outside the other conditions.
 */
class NestedConditionTest extends TestCase {

/**
 * A query over an in-memory SQLite connection (quote character: ").
 *
 * @return Query Query selecting from "assignments" (alias Assignments)
 */
    private function _query(): Query {
        $connection = new Connection(['driver' => 'pdo_sqlite', 'memory' => true, '_configName' => 'test']);
        $query = new Query($connection);

        return $query->select('Assignments.id')->from('assignments', 'Assignments');
    }

/**
 * The SQL of the query's DBAL builder, on one line.
 *
 * @param Query $query Query
 * @return string SQL
 */
    private function _sql(Query $query): string {
        $builder = (new ReflectionMethod(Query::class, '_loadBuilder'))->invoke($query);

        return trim((string) preg_replace('/\s+/', ' ', $builder->getSQL()));
    }

/**
 * An OR with a single parameter is still wrapped.
 *
 * @return void
 */
    public function testOrWithOneParameterIsWrapped(): void {
        $query = $this->_query()->where([
            'municipality_id' => 7,
            'OR' => ['valid_to IS' => null, 'valid_to >=' => '1969-10-09'],
        ]);

        $this->assertStringContainsString('"municipality_id" = ? AND ("valid_to" IS NULL OR "valid_to" >= ?)', $this->_sql($query));
    }

/**
 * An OR with no parameter at all is wrapped too.
 *
 * @return void
 */
    public function testOrWithoutParametersIsWrapped(): void {
        $query = $this->_query()->where([
            'municipality_id' => 7,
            'OR' => ['valid_to IS' => null, 'valid_from IS' => null],
        ]);

        $this->assertStringContainsString('"municipality_id" = ? AND ("valid_to" IS NULL OR "valid_from" IS NULL)', $this->_sql($query));
    }

/**
 * A single condition needs no parentheses, as before.
 *
 * @return void
 */
    public function testSingleConditionIsNotWrapped(): void {
        $query = $this->_query()->where([
            'municipality_id' => 7,
            'OR' => ['valid_to IS' => null],
        ]);

        $this->assertStringContainsString('"municipality_id" = ? AND "valid_to" IS NULL', $this->_sql($query));
        $this->assertStringNotContainsString('(', $this->_sql($query));
    }

}
