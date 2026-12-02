<?php
/**
 * NATAPHP – clearWhere() / clearHaving() and the replace semantics of where() / having().
 */

namespace Nata\Test\ORM;

use Nata\Database\Connection;
use Nata\Database\Query as DatabaseQuery;
use Nata\ORM\Query;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * where() and having() replace the existing conditions; andWhere() / andHaving() add to
 * them; clearWhere() / clearHaving() remove them explicitly.
 */
class QueryClearTest extends TestCase {

/**
 * An ORM query over an in-memory SQLite connection, built without a Table.
 *
 * @return Query Query selecting from "sessions" (alias Sessions)
 */
    private function _query(): Query {
        $connection = new Connection(['driver' => 'pdo_sqlite', 'memory' => true, '_configName' => 'test']);
        $query = (new ReflectionClass(Query::class))->newInstanceWithoutConstructor();
        (new ReflectionClass(DatabaseQuery::class))->getProperty('_connection')->setValue($query, $connection);
        $query->select('Sessions.id')->from('sessions', 'Sessions');

        return $query;
    }

/**
 * The SQL of the query's DBAL builder, on one line.
 *
 * @param Query $query Query
 * @return string SQL
 */
    private function _sql(Query $query): string {
        $builder = (new ReflectionMethod(DatabaseQuery::class, '_loadBuilder'))->invoke($query);

        return trim((string) preg_replace('/\s+/', ' ', $builder->getSQL()));
    }

/**
 * where() keeps the conditions set before it.
 *
 * @return void
 */
    public function testWhereAddsToExistingConditions(): void {
        $sql = $this->_sql($this->_query()->where(['account_id' => 1])->where(['active' => 1]));

        $this->assertStringContainsString('WHERE ("account_id" = ?) AND ("active" = ?)', $sql);
    }

/**
 * where() with an empty array adds nothing and keeps the conditions.
 *
 * @return void
 */
    public function testWhereEmptyKeepsConditions(): void {
        $sql = $this->_sql($this->_query()->where(['account_id' => 1])->where([]));

        $this->assertStringContainsString('WHERE "account_id" = ?', $sql);
    }

/**
 * andWhere() keeps them.
 *
 * @return void
 */
    public function testAndWhereKeepsExistingConditions(): void {
        $sql = $this->_sql($this->_query()->where(['account_id' => 1])->andWhere(['active' => 1]));

        $this->assertStringContainsString('"account_id" = ?', $sql);
        $this->assertStringContainsString('"active" = ?', $sql);
    }

/**
 * clearWhere() removes the WHERE clause and its parameters.
 *
 * @return void
 */
    public function testClearWhereRemovesConditionsAndParams(): void {
        $query = $this->_query()->where(['account_id' => 1])->andWhere(['active' => 1]);
        $result = $query->clearWhere();

        $this->assertSame($query, $result);
        $this->assertStringNotContainsString('WHERE', $this->_sql($query));
        $this->assertSame([], $query->getParameterManager()->get('where'));
    }

/**
 * clearWhere()->where() leaves only the new conditions.
 *
 * @return void
 */
    public function testClearWhereThenWhere(): void {
        $sql = $this->_sql($this->_query()->where(['account_id' => 1])->clearWhere()->where(['id' => 5]));

        $this->assertStringNotContainsString('account_id', $sql);
        $this->assertStringContainsString('WHERE "id" = ?', $sql);
    }

/**
 * having() keeps the HAVING conditions set before it.
 *
 * @return void
 */
    public function testHavingAddsToExistingConditions(): void {
        $sql = $this->_sql($this->_query()->having(['total >' => 1])->having(['total <' => 9]));

        $this->assertStringContainsString('HAVING ("total" > ?) AND ("total" < ?)', $sql);
    }

/**
 * clearHaving()->having() leaves only the new conditions.
 *
 * @return void
 */
    public function testClearHavingThenHaving(): void {
        $sql = $this->_sql($this->_query()->having(['total >' => 1])->clearHaving()->having(['total <' => 9]));

        $this->assertStringContainsString('HAVING "total" < ?', $sql);
        $this->assertStringNotContainsString('"total" > ?', $sql);
    }

/**
 * clearHaving() removes the HAVING clause and keeps WHERE.
 *
 * @return void
 */
    public function testClearHavingKeepsWhere(): void {
        $query = $this->_query()->where(['active' => 1])->having(['total >' => 1]);
        $query->clearHaving();
        $sql = $this->_sql($query);

        $this->assertStringNotContainsString('HAVING', $sql);
        $this->assertStringContainsString('WHERE "active" = ?', $sql);
    }

}
