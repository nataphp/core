<?php
/**
 * NATAPHP – conditions with an empty list or null, and groups inside an OR.
 */

namespace Nata\Test\Database;

use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

/**
 * An empty IN list and a null value dropped the condition, so the query matched
 * every row: `deleteAll(['id' => []])` deleted the whole table. A group without
 * a key inside an OR was flattened into the OR instead of being AND-ed.
 */
class ConditionValueTest extends TestCase {

    private static int $_count = 0;

    private \Doctrine\DBAL\Connection $_db;

    protected function setUp(): void {
        TableRegistry::clear();
        $name = 'condition_value_' . (++self::$_count);
        ConnectionManager::config($name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $name]);
        Configure::write('Database.config', $name);
        $this->_db = ConnectionManager::get($name)->getDoctrineConnection();
        $this->_db->executeStatement('CREATE TABLE topics (id INTEGER PRIMARY KEY AUTOINCREMENT, title VARCHAR(50) NULL, parent_id INT NULL)');
        $this->_db->executeStatement("INSERT INTO topics (title, parent_id) VALUES ('a', NULL), ('b', 1), ('c', 1)");
    }

    private function _titles(array $conditions): array {
        $rows = TableRegistry::get('Topics')->find()->where($conditions)->order('Topics.id')->hydrate(false)->toArray();

        return array_column($rows, 'title');
    }

    public function testEmptyInMatchesNothing(): void {
        $this->assertSame([], $this->_titles(['id' => []]));
        $this->assertSame([], $this->_titles(['id IN' => []]));
        $this->assertSame(['b'], $this->_titles(['OR' => ['id IN' => [], 'title' => 'b']]));
    }

    public function testEmptyNotInMatchesEverything(): void {
        $this->assertSame(['a', 'b', 'c'], $this->_titles(['id NOT IN' => []]));
        $this->assertSame(['a'], $this->_titles(['id NOT IN' => [], 'title' => 'a']));
    }

    public function testDeleteAllWithEmptyListDeletesNothing(): void {
        TableRegistry::get('Topics')->deleteAll(['id' => []]);

        $this->assertSame(3, (int)$this->_db->fetchOne('SELECT COUNT(*) FROM topics'));
    }

    public function testNullIsIsNull(): void {
        $this->assertSame(['a'], $this->_titles(['parent_id' => null]));
        $this->assertSame(['b', 'c'], $this->_titles(['parent_id !=' => null]));
        $this->assertSame(['b', 'c'], $this->_titles(['parent_id <>' => null]));
    }

    public function testDeleteAllWithNullDeletesOnlyNullRows(): void {
        TableRegistry::get('Topics')->deleteAll(['parent_id' => null]);

        $this->assertSame(2, (int)$this->_db->fetchOne('SELECT COUNT(*) FROM topics'));
    }

    public function testGroupsInsideOrAreAnded(): void {
        $this->assertSame(['a'], $this->_titles(['OR' => [['title' => 'b', 'parent_id' => 2], ['title' => 'a']]]));
        $this->assertSame(['a', 'c'], $this->_titles(['OR' => [['title' => 'c', 'parent_id' => 1], ['title' => 'a']]]));
    }

    public function testStringGroupInsideOr(): void {
        $this->assertSame(['a', 'c'], $this->_titles(['OR' => ['Topics.id > 2', 'title' => 'a']]));
    }

}
