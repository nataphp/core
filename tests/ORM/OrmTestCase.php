<?php
/**
 * NATAPHP – a base for the ORM tests: one SQLite database in memory per test.
 */

namespace Nata\Test\ORM;

use Doctrine\DBAL\Connection;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

/**
 * Each test gets its own connection (a new name, so the schema cache of one
 * test never answers for another) and the tables its `schema()` creates.
 */
abstract class OrmTestCase extends TestCase {

    private static int $_count = 0;

    protected Connection $db;

    /**
     * Opens a new in-memory database and creates the tables of `schema()`.
     *
     * @return void
     */
    protected function setUp(): void {
        TableRegistry::clear();
        $name = 'orm_' . (++self::$_count);
        ConnectionManager::config($name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $name]);
        Configure::write('Database.config', $name);
        $this->db = ConnectionManager::get($name)->getDoctrineConnection();
        // MySQL has a JSON type; SQLite needs to be told that "json" is one
        $this->db->getDatabasePlatform()->registerDoctrineTypeMapping('json', 'json');
        foreach ($this->schema() as $statement) {
            $this->db->executeStatement($statement);
        }
    }

    /**
     * Clears the registry, so no table of this test reaches the next one.
     *
     * @return void
     */
    protected function tearDown(): void {
        TableRegistry::clear();
        Configure::delete('Time.now');
    }

    /**
     * The SQL statements that create and fill the tables of the test.
     *
     * @return array<string>
     */
    abstract protected function schema(): array;

    /**
     * One column of every row of a query, in order.
     *
     * @param iterable $rows Query or result set.
     * @param string $field Field to read.
     * @return array
     */
    protected function column(iterable $rows, string $field): array {
        $values = [];
        foreach ($rows as $row) {
            $values[] = $row->get($field);
        }
        return $values;
    }

    /**
     * One column of a table, read straight from the database.
     *
     * @param string $sql SELECT of one column.
     * @return array
     */
    protected function dbColumn(string $sql): array {
        return $this->db->fetchFirstColumn($sql);
    }
}
