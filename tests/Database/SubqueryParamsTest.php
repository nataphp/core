<?php
/**
 * NATAPHP-3 – a subquery's parameters are read after its SQL is built.
 */

namespace Nata\Test\Database;

use Nata\Database\Connection;
use Nata\Database\Query;
use PHPUnit\Framework\TestCase;

/**
 * Comparison read params() before sql(), so the parameters a query adds while
 * building its SQL (ORM\Query fires Model.beforeFind in sql()) were lost: an
 * extra "?" (MySQL: invalid parameter number; SQLite: NULL, wrong results).
 */
class SubqueryParamsTest extends TestCase {

    private function connection(): Connection {
        $connection = new Connection(['driver' => 'pdo_sqlite', 'memory' => true, '_configName' => 'test']);
        $db = $connection->getDoctrineConnection();
        $db->executeStatement('CREATE TABLE a (id INTEGER, tenant_id INTEGER)');
        $db->executeStatement('CREATE TABLE b (id INTEGER)');
        $db->executeStatement('INSERT INTO a VALUES (1, 7)');
        $db->executeStatement('INSERT INTO b VALUES (1)');
        return $connection;
    }

    /**
     * Like an ORM\Query with a beforeFind: the condition only joins when the SQL is built.
     */
    private function subquery(Connection $connection): Query {
        $subquery = new class($connection) extends Query {
            private bool $applied = false;
            public function sql() {
                if (!$this->applied) {
                    $this->applied = true;
                    $this->andWhere(['A.tenant_id' => 7]);
                }
                return parent::sql();
            }
        };
        return $subquery->select('A.id')->from('a', 'A');
    }

    public function testInSubquery(): void {
        $connection = $this->connection();
        $query = (new Query($connection))->select('B.id')->from('b', 'B')
            ->where(['B.id IN' => $this->subquery($connection)]);

        $this->assertCount(1, $query->fetchAll());
    }

    public function testComparisonWithSubquery(): void {
        $connection = $this->connection();
        $query = (new Query($connection))->select('B.id')->from('b', 'B')
            ->where(['B.id =' => $this->subquery($connection)]);

        $this->assertCount(1, $query->fetchAll());
    }

}
