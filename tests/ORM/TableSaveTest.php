<?php
/**
 * NATAPHP – ORM: save(), insert(), update(), delete(), updateAll(), deleteAll()
 * and the model events around them.
 */

namespace Nata\Test\ORM;

use Nata\Core\Configure;
use Nata\Event\Event;
use Nata\I18n\Time;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

class NotesTable extends Table {

    protected $_table = 'notes';

    protected $_alias = 'Notes';

    protected $_matchUnique = false;

    /** @var array<string> */
    public array $calls = [];

    /** @var bool|null What beforeSave and beforeDelete return. */
    public ?bool $answer = null;

    public function beforeSave(Event $event, Entity $entity, array $options = []) {
        $this->calls[] = 'beforeSave';
        if ($entity->get('title') === 'shout') {
            $entity->set('title', 'SHOUT');
        }
        return $this->answer;
    }

    public function beforeInsert(Event $event, Entity $entity, array $options = []) {
        $this->calls[] = 'beforeInsert';
    }

    public function afterInsert(Event $event, Entity $entity, array $options = []) {
        $this->calls[] = 'afterInsert';
    }

    public function beforeUpdate(Event $event, Entity $entity, array $options = []) {
        $this->calls[] = 'beforeUpdate';
    }

    public function afterUpdate(Event $event, Entity $entity, array $options = []) {
        $this->calls[] = 'afterUpdate';
    }

    public function afterSave(Event $event, Entity $entity, array $options = []) {
        $this->calls[] = 'afterSave:' . ($entity->isDirty() ? 'dirty' : 'clean') . ':' . ($entity->cleaned('title') ? 'title saved' : 'title kept') . ':' . ($entity->hasChanged('title') ? 'changed' : 'unchanged');
    }

    public function beforeDelete(Event $event, Entity $entity, array $options = []) {
        $this->calls[] = 'beforeDelete';
        return $this->answer;
    }

    public function afterDelete(Event $event, Entity $entity, array $options = []) {
        $this->calls[] = 'afterDelete';
    }
}

class TableSaveTest extends OrmTestCase {

    private ?NotesTable $_notes = null;

    protected function schema(): array {
        return [
            "CREATE TABLE notes (id INTEGER PRIMARY KEY AUTOINCREMENT, title VARCHAR(50) NOT NULL DEFAULT 'untitled', body TEXT NULL, meta TEXT NULL, views INTEGER NOT NULL DEFAULT 0, due DATETIME NULL, created DATETIME NULL, updated DATETIME NULL)",
            "INSERT INTO notes (title, body) VALUES ('first', 'one')",
        ];
    }

    private function notes(): NotesTable {
        return $this->_notes ??= TableRegistry::get('Notes', ['className' => NotesTable::class]);
    }

    private function row(int $id): array {
        return $this->db->fetchAssociative('SELECT * FROM notes WHERE id = ?', [$id]);
    }

    public function testSaveInsertsANewEntity(): void {
        $note = $this->notes()->save(['title' => 'second', 'body' => 'two']);
        $this->assertSame(2, (int)$note->id);
        $this->assertFalse($note->isNew());
        $this->assertTrue($note->wasNew());
        $this->assertSame('second', $this->row(2)['title']);
        $this->assertNotNull($this->row(2)['created']);
    }

    public function testSaveUpdatesOnlyTheDirtyFields(): void {
        $note = $this->notes()->get(1);
        $this->db->executeStatement("UPDATE notes SET body = 'changed elsewhere' WHERE id = 1");
        $note->set('title', 'renamed');
        $this->notes()->save($note);

        $row = $this->row(1);
        $this->assertSame('renamed', $row['title']);
        $this->assertSame('changed elsewhere', $row['body']);
        $this->assertNotNull($row['updated']);
    }

    public function testAnEntityWithNothingDirtyIsNotSaved(): void {
        $note = $this->notes()->get(1);
        $this->assertSame($note, $this->notes()->save($note));
        $this->assertSame([], $this->notes()->calls);
    }

    public function testStringsAreTrimmed(): void {
        $note = $this->notes()->save(['title' => '  spaced  ']);
        $this->assertSame('spaced', $this->row((int)$note->id)['title']);
    }

    public function testAnEmptyValueForANotNullColumnIsSkipped(): void {
        $note = $this->notes()->save(['title' => '', 'body' => 'x']);
        $this->assertSame('untitled', $this->row((int)$note->id)['title']);

        $note = $this->notes()->get(1)->set('title', '');
        $this->notes()->save($note);
        $this->assertSame('first', $this->row(1)['title']);
    }

    public function testAnEmptyStringForANullableColumnIsNull(): void {
        $this->notes()->save($this->notes()->get(1)->set('body', ''));
        $this->assertNull($this->row(1)['body']);
    }

    public function testBooleansAreWrittenAsIntegers(): void {
        $note = $this->notes()->save(['title' => 'bool', 'views' => true]);
        $this->assertSame(1, (int)$this->row((int)$note->id)['views']);
    }

    public function testDatetimesAreStoredInUtc(): void {
        $note = $this->notes()->save(['title' => 'due', 'due' => new Time('2026-07-10 10:00:00', 'Europe/Lisbon')]);
        $this->assertSame('2026-07-10 09:00:00', $this->row((int)$note->id)['due']);
    }

    // hasChanged() is a value replaced by another: on an insert nothing was replaced, cleaned() tells what was saved
    public function testEventOrderOnInsertAndUpdate(): void {
        $note = $this->notes()->save(['title' => 'events']);
        $this->assertSame(['beforeSave', 'beforeInsert', 'afterInsert', 'afterSave:clean:title saved:unchanged'], $this->notes()->calls);

        $this->notes()->calls = [];
        $this->notes()->save($note->set('body', 'more'));
        $this->assertSame(['beforeSave', 'beforeUpdate', 'afterUpdate', 'afterSave:clean:title kept:unchanged'], $this->notes()->calls);
    }

    public function testHasChangedAfterAnUpdate(): void {
        $this->notes()->save($this->notes()->get(1)->set('title', 'renamed'));
        $this->assertSame(['beforeSave', 'beforeUpdate', 'afterUpdate', 'afterSave:clean:title saved:changed'], $this->notes()->calls);
    }

    public function testBeforeSaveCanChangeTheEntity(): void {
        $note = $this->notes()->save(['title' => 'shout']);
        $this->assertSame('SHOUT', $this->row((int)$note->id)['title']);
    }

    public function testBeforeSaveReturningFalseCancelsTheSave(): void {
        $this->notes()->answer = false;
        $this->assertFalse($this->notes()->save(['title' => 'cancelled']));
        $this->assertSame(1, (int)$this->db->fetchOne('SELECT COUNT(*) FROM notes'));
    }

    public function testBeforeDeleteReturningFalseCancelsTheDelete(): void {
        $this->notes()->answer = false;
        $this->assertFalse($this->notes()->delete($this->notes()->get(1)));
        $this->assertSame(1, (int)$this->db->fetchOne('SELECT COUNT(*) FROM notes'));
        $this->assertSame(['beforeDelete'], $this->notes()->calls);
    }

    public function testDelete(): void {
        $this->assertTrue($this->notes()->delete($this->notes()->get(1)));
        $this->assertSame(0, (int)$this->db->fetchOne('SELECT COUNT(*) FROM notes'));
        $this->assertSame(['beforeDelete', 'afterDelete'], $this->notes()->calls);
    }

    public function testDeletingARowThatIsGoneRunsNoAfterDelete(): void {
        $note = $this->notes()->get(1);
        $this->db->executeStatement('DELETE FROM notes');
        $this->assertFalse($this->notes()->delete($note));
        $this->assertSame(['beforeDelete'], $this->notes()->calls);
    }

    public function testUpdateAllAndDeleteAllRunNoEntityEvents(): void {
        $this->notes()->save(['title' => 'second']);
        $this->notes()->calls = [];

        $this->notes()->updateAll(['views' => 5], ['title' => 'second']);
        $this->assertSame([0, 5], array_map('intval', $this->dbColumn('SELECT views FROM notes ORDER BY id')));

        $this->notes()->deleteAll(['title' => 'second']);
        $this->assertSame(['first'], $this->dbColumn('SELECT title FROM notes'));
        $this->assertSame([], $this->notes()->calls);
    }

    public function testDeleteAllWithoutConditionsDeletesNothing(): void {
        $this->assertFalse($this->notes()->deleteAll([]));
        $this->assertSame(1, (int)$this->db->fetchOne('SELECT COUNT(*) FROM notes'));
    }

    public function testTheTimestampsComeFromTheFixedClock(): void {
        Configure::write('Time.now', '2026-03-01 12:00:00');
        $note = $this->notes()->save(['title' => 'clock']);
        $this->assertStringStartsWith('2026-03-01', $this->row((int)$note->id)['created']);
    }

    public function testFillTakesOnlyTheFillableFields(): void {
        $note = new class extends Entity {
            protected $_fillable = ['title'];
        };
        $note->fill(['title' => 'filled', 'views' => 99, 'id' => 7]);
        $this->assertSame('filled', $note->title);
        $this->assertFalse($note->has('views'));
        $this->assertFalse($note->has('id'));
    }

    public function testTransactionalCommitsAndRollsBack(): void {
        $connection = $this->notes()->connection();
        $connection->transactional(fn() => $this->notes()->save(['title' => 'kept']));

        try {
            $connection->transactional(function () {
                $this->notes()->save(['title' => 'lost']);
                throw new \RuntimeException('fail');
            });
        } catch (\RuntimeException $e) {
        }

        $this->assertSame(['first', 'kept'], $this->dbColumn('SELECT title FROM notes ORDER BY id'));
    }

    public function testANestedTransactionIsASavepoint(): void {
        $connection = $this->notes()->connection();
        $connection->transactional(function () use ($connection) {
            $this->notes()->save(['title' => 'outer']);
            try {
                $connection->transactional(function () {
                    $this->notes()->save(['title' => 'inner']);
                    throw new \RuntimeException('fail');
                });
            } catch (\RuntimeException $e) {
            }
        });

        $this->assertSame(['first', 'outer'], $this->dbColumn('SELECT title FROM notes ORDER BY id'));
    }
}
