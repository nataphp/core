<?php
/**
 * NATAPHP – core callers that no longer drop conditions set earlier on a query.
 */

namespace Nata\Test\ORM;

use Nata\Database\Connection;
use Nata\Database\Query as DatabaseQuery;
use Nata\ORM\Query;
use Nata\ORM\Table;
use PHPUnit\Framework\TestCase;
use RecordNotFoundException;
use ReflectionClass;

/**
 * where() replaces the existing conditions, so core code that adds a condition to a query
 * it did not create uses andWhere(): get() with the conditions option, applyOptions().
 */
class QueryWhereReplaceTest extends TestCase {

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
 * The conditions option adds to the existing conditions.
 *
 * @return void
 */
    public function testApplyOptionsAddsConditions(): void {
        $query = $this->_query()->where(['account_id' => 1]);
        $query->applyOptions(['conditions' => ['active' => 1]]);

        $where = (string) $query->where();
        $this->assertStringContainsString('account_id', $where);
        $this->assertStringContainsString('active', $where);
    }

/**
 * get() keeps the conditions option: a row of another account is not found.
 *
 * @return void
 */
    public function testGetKeepsConditionsOption(): void {
        $connection = new Connection(['driver' => 'pdo_sqlite', 'memory' => true, '_configName' => 'test']);
        $doctrine = $connection->getDoctrineConnection();
        $doctrine->executeStatement('CREATE TABLE notes (id INTEGER PRIMARY KEY, account_id INTEGER NOT NULL, title TEXT)');
        $doctrine->executeStatement("INSERT INTO notes (id, account_id, title) VALUES (1, 1, 'Conta 1')");
        $table = new Table([
            'table' => 'notes',
            'className' => 'Notes',
            'tablePrefix' => null,
            'registryAlias' => 'Notes',
            'connection' => $connection
        ]);

        $this->assertSame('Conta 1', $table->get(1, ['conditions' => ['Notes.account_id' => 1]])->get('title'));

        $this->expectException(RecordNotFoundException::class);
        $table->get(1, ['conditions' => ['Notes.account_id' => 2]]);
    }

}
