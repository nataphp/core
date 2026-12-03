<?php
/**
 * NATAPHP – save() closes the transaction it opens, dates, options in the model events.
 */

namespace Nata\Test\ORM;

use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\Event\Event;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * - An exception inside save() (unique index, foreign key, SQL error) left the
 *   transaction open: every later save of the request became a savepoint that
 *   was never committed.
 * - A DATE column was converted to UTC and saved one day earlier in a timezone
 *   ahead of UTC.
 * - Table::insert(), update() and delete() dispatched their events without
 *   options, and CounterCache needs them (ArgumentCountError after the delete).
 */
class SaveTransactionTest extends TestCase {

    private static int $_count = 0;

    private \Doctrine\DBAL\Connection $_db;

    protected function setUp(): void {
        TableRegistry::clear();
        $name = 'save_transaction_' . (++self::$_count);
        ConnectionManager::config($name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $name]);
        Configure::write('Database.config', $name);
        $this->_db = ConnectionManager::get($name)->getDoctrineConnection();
        $this->_db->executeStatement('CREATE TABLE journals (id INTEGER PRIMARY KEY AUTOINCREMENT, title VARCHAR(50) NULL, published DATE NULL)');
        $this->_db->executeStatement('CREATE UNIQUE INDEX journals_title ON journals (title)');
        $this->_db->executeStatement("INSERT INTO journals (title) VALUES ('a')");
    }

    public function testExceptionRollsBackAndRethrows(): void {
        $journals = TableRegistry::get('Journals')->matchUnique(false);
        try {
            $journals->save(['title' => 'a']);
            $this->fail('The unique index violation was not thrown');
        } catch (Throwable $e) {
            $this->assertStringContainsStringIgnoringCase('unique', $e->getMessage());
        }

        $this->assertSame(0, $this->_db->getTransactionNestingLevel());
    }

    public function testNextSaveIsCommitted(): void {
        $journals = TableRegistry::get('Journals')->matchUnique(false);
        try {
            $journals->save(['title' => 'a']);
        } catch (Throwable $e) {
        }

        $this->assertNotFalse($journals->save(['title' => 'd']));
        $this->assertFalse($this->_db->isTransactionActive());
        $this->assertSame(2, (int)$this->_db->fetchOne('SELECT COUNT(*) FROM journals'));
    }

    public function testDateIsSavedAsGiven(): void {
        $timezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Lisbon');
        try {
            TableRegistry::get('Journals')->save(['title' => 'd', 'published' => '2026-07-10']);
        } finally {
            date_default_timezone_set($timezone);
        }

        $this->assertSame('2026-07-10', $this->_db->fetchOne("SELECT published FROM journals WHERE title = 'd'"));
    }

    public function testInsertUpdateAndDeleteEventsCarryOptions(): void {
        $journals = TableRegistry::get('Journals');
        $received = [];
        foreach (['afterInsert', 'afterUpdate', 'afterDelete'] as $name) {
            $journals->eventManager()->on('Model.' . $name, function (Event $event, Entity $entity, array $options) use ($name, &$received) {
                $received[$name] = $options;
            }, ['passParams' => true]);
        }

        $journal = $journals->insert(['title' => 'i'], ['marker' => 1]);
        $journals->update($journal, ['marker' => 2]);
        $journals->delete($journal, ['marker' => 3]);

        $this->assertSame(1, $received['afterInsert']['marker'] ?? null);
        $this->assertSame(2, $received['afterUpdate']['marker'] ?? null);
        $this->assertSame(3, $received['afterDelete']['marker'] ?? null);
    }

}
