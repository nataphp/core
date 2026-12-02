<?php
/**
 * NATAPHP – how Table::save() matches an entity to an existing row.
 */

namespace Nata\Test\ORM;

use LogicException;
use Nata\Database\Connection;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use PHPUnit\Framework\TestCase;

/**
 * save() looked for an existing row with "pk = ? OR unique index 1 OR unique index 2",
 * LIMIT 1, on every save: a loaded entity whose unique column changed to another row's
 * value updated that other row, and indexes matching different rows picked one at random.
 * Now the primary key alone identifies an entity that has it, and unique indexes are
 * used only for new entities without it, as allowed by matchUnique.
 */
class SaveMatchUniqueTest extends TestCase {

/**
 * Table "users" (id, email unique, username unique, name) over in-memory SQLite,
 * with two rows.
 *
 * @param bool|string|array|null $matchUnique Table's matchUnique
 * @return Table
 */
    private function _table($matchUnique = null): Table {
        $connection = new Connection(['driver' => 'pdo_sqlite', 'memory' => true, '_configName' => 'test']);
        $doctrine = $connection->getDoctrineConnection();
        $doctrine->executeStatement('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, email VARCHAR(100) NOT NULL, username VARCHAR(50) NULL, name VARCHAR(100) NULL)');
        $doctrine->executeStatement('CREATE UNIQUE INDEX users_email ON users (email)');
        $doctrine->executeStatement('CREATE UNIQUE INDEX users_username ON users (username)');
        $doctrine->executeStatement("INSERT INTO users (email, username, name) VALUES ('ana@x.pt', 'ana', 'Ana'), ('rui@x.pt', 'rui', 'Rui')");

        $table = new SqliteUsersTable([
            'table' => 'users',
            'className' => 'Users',
            'tablePrefix' => null,
            'registryAlias' => 'Users',
            'connection' => $connection
        ]);

        return $table->matchUnique($matchUnique);
    }

/**
 * Rows of the table, by id.
 *
 * @param Table $table Table
 * @return array
 */
    private function _rows(Table $table): array {
        $rows = $table->connection()->getDoctrineConnection()->fetchAllAssociative('SELECT id, email, username, name FROM users ORDER BY id');

        return array_column($rows, null, 'id');
    }

/**
 * A new entity without primary key updates the row of its unique index (legacy default).
 *
 * @return void
 */
    public function testNewEntityMatchesByUniqueIndex(): void {
        $table = $this->_table();
        $entity = $table->save(['email' => 'rui@x.pt', 'name' => 'Rui Silva']);

        $this->assertInstanceOf(Entity::class, $entity);
        $this->assertEquals(2, $entity->get('id'));
        $this->assertFalse($entity->wasNew());
        $this->assertCount(2, $this->_rows($table));
        $this->assertSame('Rui Silva', $this->_rows($table)[2]['name']);
    }

/**
 * With matchUnique false a new entity without primary key is inserted.
 *
 * @return void
 */
    public function testMatchUniqueFalseInserts(): void {
        $table = $this->_table(false);
        $entity = $table->save(['email' => 'eva@x.pt', 'name' => 'Eva']);

        $this->assertTrue($entity->wasNew());
        $this->assertEquals(3, $entity->get('id'));

        $this->expectException(\Throwable::class);
        $table->save(['email' => 'rui@x.pt', 'name' => 'Rui Silva']);
    }

/**
 * The save option overrides the table's value.
 *
 * @return void
 */
    public function testOptionOverridesTable(): void {
        $table = $this->_table(false);
        $entity = $table->save(['email' => 'rui@x.pt', 'name' => 'Rui Silva'], ['matchUnique' => ['email']]);

        $this->assertEquals(2, $entity->get('id'));
        $this->assertSame('Rui Silva', $this->_rows($table)[2]['name']);
    }

/**
 * An entity with its primary key is matched by it alone: changing its unique column to
 * another row's value must not update that other row.
 *
 * @return void
 */
    public function testPrimaryKeyWinsOverUniqueIndex(): void {
        $table = $this->_table(true);
        $entity = $table->newEntity(['id' => 1]);
        $entity->set('email', 'rui@x.pt');
        $entity->set('name', 'Ana Changed');

        try {
            $table->save($entity);
            $this->fail('Expected a duplicate key error');
        } catch (\Throwable $exception) {
            $this->assertNotInstanceOf(LogicException::class, $exception);
        }

        $rows = $this->_rows($table);
        $this->assertSame('Rui', $rows[2]['name']);
        $this->assertSame('Ana', $rows[1]['name']);
    }

/**
 * An entity with a primary key that doesn't exist is inserted with it.
 *
 * @return void
 */
    public function testMissingPrimaryKeyRowIsInserted(): void {
        $table = $this->_table(true);
        $entity = $table->save(['id' => 10, 'email' => 'eva@x.pt']);

        $this->assertTrue($entity->wasNew());
        $this->assertArrayHasKey(10, $this->_rows($table));
    }

/**
 * Unique indexes that match different rows make the save ambiguous.
 *
 * @return void
 */
    public function testAmbiguousUniqueIndexesThrow(): void {
        $table = $this->_table(true);

        $this->expectException(LogicException::class);
        $table->save(['email' => 'ana@x.pt', 'username' => 'rui', 'name' => 'Mixed']);
    }

/**
 * Restricted to one index, the other doesn't take part in the match.
 *
 * @return void
 */
    public function testRestrictedIndexIsNotAmbiguous(): void {
        $table = $this->_table(['email']);
        $entity = $table->save(['email' => 'ana@x.pt', 'name' => 'Ana Silva']);

        $this->assertEquals(1, $entity->get('id'));
        $this->assertSame('Ana Silva', $this->_rows($table)[1]['name']);
    }

/**
 * A column list that is not a unique index is refused.
 *
 * @return void
 */
    public function testUnknownIndexThrows(): void {
        $table = $this->_table(['name']);

        $this->expectException(LogicException::class);
        $table->save(['email' => 'ana@x.pt', 'name' => 'Ana']);
    }

/**
 * The after event reports the operation done, not what the entity claimed to be.
 *
 * @return void
 */
    public function testAfterEventFollowsOperation(): void {
        $table = $this->_table(true);
        $fired = [];
        foreach (['Model.afterInsert', 'Model.afterUpdate'] as $eventName) {
            $table->eventManager()->on($eventName, function () use (&$fired, $eventName) {
                $fired[] = $eventName;
            });
        }

        $table->save(['email' => 'rui@x.pt', 'name' => 'Rui Silva']);
        $table->save(['email' => 'eva@x.pt', 'name' => 'Eva']);

        $this->assertSame(['Model.afterUpdate', 'Model.afterInsert'], $fired);
    }
}

/**
 * Table whose UPDATE has no alias: SQLite has no "UPDATE users Users", which the ORM
 * writes for MySQL. Only the statement's form changes, not what save() decides.
 */
class SqliteUsersTable extends Table {

/**
 * ORM query whose UPDATE names the bare table.
 *
 * @return \Nata\ORM\Query
 */
    public function query() {
        return new class($this) extends \Nata\ORM\Query {
            public function update($table = null, $alias = null) {
                return \Nata\Database\Query::update('users');
            }
        };
    }
}
