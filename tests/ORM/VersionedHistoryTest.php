<?php
/**
 * NATAPHP – ORM: the VersionedHistory behavior (snapshots, history, restore, pruning).
 */

namespace Nata\Test\ORM;

use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

class VersionedHistoryTest extends OrmTestCase {

    protected function schema(): array {
        return [
            'CREATE TABLE documents (id INTEGER PRIMARY KEY AUTOINCREMENT, title VARCHAR(50), body TEXT NULL, created DATETIME NULL, updated DATETIME NULL)',
            'CREATE TABLE codes (code VARCHAR(10) PRIMARY KEY, label VARCHAR(50))',
            'CREATE TABLE entity_versions (id INTEGER PRIMARY KEY AUTOINCREMENT, foreign_model VARCHAR(100) NOT NULL, foreign_id VARCHAR(50) NOT NULL, version INTEGER NOT NULL DEFAULT 1, snapshot JSON NOT NULL,'
                . ' url TEXT NULL, referer TEXT NULL, ip_address VARCHAR(255) NULL, env VARCHAR(255) NULL, source VARCHAR(255) NULL,'
                . " change_type VARCHAR(30) NOT NULL DEFAULT 'updated', changed_by_model VARCHAR(100) NULL, changed_by_id INTEGER NULL, changed_at DATETIME NOT NULL)",
        ];
    }

    private function documents(array $config = []): Table {
        $documents = TableRegistry::get('Documents');
        $documents->addBehavior('VersionedHistory', $config);
        return $documents;
    }

    private function snapshots(): array {
        return array_map(fn($json) => json_decode($json, true), $this->dbColumn('SELECT snapshot FROM entity_versions ORDER BY id'));
    }

    public function testEverySaveStoresASnapshot(): void {
        $documents = $this->documents();
        $document = $documents->save(['title' => 'v1', 'body' => 'one']);
        $documents->save($document->set('title', 'v2'));

        $rows = $this->db->fetchAllAssociative('SELECT foreign_model, foreign_id, version, change_type, source FROM entity_versions ORDER BY id');
        $this->assertSame(['Documents', '1', '1', 'created', 'cli'], array_map('strval', array_values($rows[0])));
        $this->assertSame(['Documents', '1', '2', 'updated', 'cli'], array_map('strval', array_values($rows[1])));
    }

    public function testTheSnapshotIsJsonEncodedOnce(): void {
        $this->documents()->save(['title' => 'v1', 'body' => 'one']);
        $snapshot = $this->snapshots()[0];
        $this->assertIsArray($snapshot);
        $this->assertSame('v1', $snapshot['title']);
        $this->assertArrayNotHasKey('updated', $snapshot);
    }

    public function testASaveWithNothingDirtyStoresNoVersion(): void {
        $documents = $this->documents();
        $document = $documents->save(['title' => 'v1']);
        $documents->save($documents->get($document->id));
        $this->assertSame(1, (int)$this->db->fetchOne('SELECT COUNT(*) FROM entity_versions'));
    }

    public function testSkipSnapshot(): void {
        $this->documents()->save(['title' => 'v1'], ['versionedHistory' => ['skipSnapshot' => true]]);
        $this->assertSame(0, (int)$this->db->fetchOne('SELECT COUNT(*) FROM entity_versions'));
    }

    public function testGetVersionHistoryIsNewestFirst(): void {
        $documents = $this->documents();
        $document = $documents->save(['title' => 'v1']);
        $documents->save($document->set('title', 'v2'));
        $documents->save($document->set('title', 'v3'));

        $history = $documents->getVersionHistory((int)$document->id);
        $this->assertSame([3, 2, 1], array_map('intval', $this->column($history, 'version')));
        $this->assertCount(1, $documents->getVersionHistory((int)$document->id, ['limit' => 1]));
        $this->assertCount(1, $documents->getVersionHistory((int)$document->id, ['changeType' => 'created']));
    }

    public function testRestoreVersion(): void {
        $documents = $this->documents();
        $document = $documents->save(['title' => 'v1', 'body' => 'one']);
        $documents->save($document->set(['title' => 'v2', 'body' => 'two']));
        $first = $this->db->fetchOne('SELECT id FROM entity_versions WHERE version = 1');

        $restored = $documents->restoreVersion((int)$document->id, (int)$first);
        $this->assertInstanceOf(Entity::class, $restored);
        $this->assertSame(['v1', 'one'], array_values($this->db->fetchAssociative('SELECT title, body FROM documents WHERE id = ?', [$document->id])));

        // a restore is not itself a version
        $this->assertSame(2, (int)$this->db->fetchOne('SELECT COUNT(*) FROM entity_versions'));
    }

    public function testRestoreRefusesAVersionOfAnotherEntity(): void {
        $documents = $this->documents();
        $documents->save(['title' => 'a']);
        $other = $documents->save(['title' => 'b']);
        $versionOfA = (int)$this->db->fetchOne('SELECT id FROM entity_versions WHERE foreign_id = 1');

        $this->assertFalse($documents->restoreVersion((int)$other->id, $versionOfA));
    }

    public function testMaxVersionsPerEntityPrunesTheOldest(): void {
        $documents = $this->documents(['maxVersionsPerEntity' => 2]);
        $document = $documents->save(['title' => 'v1']);
        $documents->save($document->set('title', 'v2'));
        $documents->save($document->set('title', 'v3'));

        $this->assertSame(['2', '3'], array_map('strval', $this->dbColumn('SELECT version FROM entity_versions ORDER BY version')));
    }

    public function testChangedByAndAuditOptions(): void {
        $user = new Entity(['id' => 7], ['source' => 'Users']);
        $this->documents()->save(['title' => 'v1'], ['versionedHistory' => ['changedBy' => $user, 'url' => '/edit', 'source' => 'import']]);

        $row = $this->db->fetchAssociative('SELECT changed_by_model, changed_by_id, url, source FROM entity_versions');
        $this->assertSame(['Users', '7', '/edit', 'import'], array_map('strval', array_values($row)));
    }

    public function testATableWhosePrimaryKeyIsNotId(): void {
        $codes = TableRegistry::get('Codes');
        $codes->primaryKey('code');
        $codes->matchUnique(false);
        $codes->addBehavior('VersionedHistory');
        $code = $codes->save(['code' => 'PT', 'label' => 'Portugal']);
        $codes->save($code->set('label', 'Portuguesa'));

        $this->assertSame(['PT', 'PT'], $this->dbColumn('SELECT foreign_id FROM entity_versions ORDER BY id'));
        $this->assertSame(['PT'], $this->column($codes->getVersionHistory('PT', ['limit' => 1]), 'foreign_id'));
    }
}
