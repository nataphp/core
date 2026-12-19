<?php
/**
 * NATAPHP – ORM: saving a polymorphic hasMany touches only the rows of that
 * association, not those of another association on the same table.
 */

namespace Nata\Test\ORM;

use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

class PolymorphicSaveTest extends TestCase {

    private static int $_count = 0;

    private \Doctrine\DBAL\Connection $_db;

    protected function setUp(): void {
        TableRegistry::clear();
        $name = 'polymorphic_save_' . (++self::$_count);
        ConnectionManager::config($name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $name]);
        Configure::write('Database.config', $name);
        $this->_db = ConnectionManager::get($name)->getDoctrineConnection();

        $this->_db->executeStatement('CREATE TABLE organizations (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50))');
        $this->_db->executeStatement('CREATE TABLE files (id INTEGER PRIMARY KEY AUTOINCREMENT, attached_to VARCHAR(50) NULL, attached_to_id INTEGER NULL, attached_to_association VARCHAR(50) NULL, path VARCHAR(50))');
        $this->_db->executeStatement("INSERT INTO organizations (name) VALUES ('A')");
        $this->_db->executeStatement("INSERT INTO files (attached_to, attached_to_id, attached_to_association, path) VALUES ('Organizations', 1, 'Docs', 'doc'), ('Organizations', 1, 'Photos', 'old-photo')");
    }

    private function organizations(array $options) {
        // SQLite has no alias in UPDATE, which the not dependent strategy runs
        TableRegistry::get('Files', ['className' => FilesNoAliasTable::class]);
        $organizations = TableRegistry::get('Organizations');
        $options += [
            'className' => 'Files',
            'polymorphic' => true,
            'foreignKey' => 'attached_to_id',
            'foreignModel' => 'attached_to',
            'foreignAssociationName' => 'attached_to_association',
        ];
        $organizations->hasMany('Photos', $options);
        $organizations->hasMany('Docs', $options);
        return $organizations;
    }

    private function files(): array {
        return $this->_db->fetchAllKeyValue('SELECT path, attached_to_association FROM files ORDER BY id');
    }

    public static function strategies(): array {
        return [
            'dependent, compare' => [['dependent' => true, 'saveStrategy' => 'compare']],
            'dependent, replace' => [['dependent' => true, 'saveStrategy' => 'replace']],
            'not dependent, compare' => [['dependent' => false, 'saveStrategy' => 'compare']],
        ];
    }

    /**
     * @dataProvider strategies
     */
    public function testSavingPhotosKeepsTheDocs(array $options): void {
        $organizations = $this->organizations($options);
        $organization = $organizations->get(1);
        $organization->photos = [['path' => 'new-photo']];
        $organizations->save($organization, ['associated' => ['Photos']]);

        $files = $this->files();
        $this->assertSame('Docs', $files['doc'] ?? null, 'the Docs row was deleted or detached');
        $this->assertSame('Photos', $files['new-photo']);
        // the old photo, not submitted, is gone or detached
        $this->assertNotSame('Photos', $files['old-photo'] ?? null);
    }
}

/**
 * SQLite has no alias in UPDATE: the files table updated without one.
 */
class FilesNoAliasTable extends \Nata\ORM\Table {

    public function query() {
        $table = $this->table();
        return new class($this, $table) extends \Nata\ORM\Query {

            private string $_bareTable;

            public function __construct($repository, string $table) {
                parent::__construct($repository);
                $this->_bareTable = $table;
            }

            public function update($table = null, $alias = null) {
                return \Nata\Database\Query::update($this->_bareTable);
            }
        };
    }
}
