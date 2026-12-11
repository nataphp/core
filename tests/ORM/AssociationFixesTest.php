<?php
/**
 * NATAPHP – ORM: count() with GROUP BY, get() cache key, contain without the
 * foreign key, Association::deleteAll()/updateAll(), nested belongsTo, save
 * strategy after a single record, order of reserved parameters.
 */

namespace Nata\Test\ORM;

use Nata\Cache\Cache;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\Database\Query as DatabaseQuery;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;
use RecordNotFoundException;

class AssociationFixesTest extends TestCase {

    private static int $_count = 0;

    private \Doctrine\DBAL\Connection $_db;

    private string $_name;

    protected function setUp(): void {
        TableRegistry::clear();
        $this->_name = 'association_fixes_' . (++self::$_count);
        ConnectionManager::config($this->_name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $this->_name]);
        Configure::write('Database.config', $this->_name);
        $this->_db = ConnectionManager::get($this->_name)->getDoctrineConnection();

        $this->_db->executeStatement('CREATE TABLE threads (id INTEGER PRIMARY KEY AUTOINCREMENT, title VARCHAR(50), account_id INTEGER, parent_id INTEGER NULL, replies_count INTEGER DEFAULT 0)');
        $this->_db->executeStatement('CREATE TABLE replies (id INTEGER PRIMARY KEY AUTOINCREMENT, thread_id INTEGER NULL, body VARCHAR(50))');
        $this->_db->executeStatement("INSERT INTO threads (title, account_id) VALUES ('a', 1), ('b', 1), ('c', 2)");
        $this->_db->executeStatement("INSERT INTO replies (thread_id, body) VALUES (1, 'r1'), (1, 'r2'), (2, 'r3')");
    }

    private function threads() {
        $this->replies();
        $threads = TableRegistry::get('Threads');
        if (!$threads->hasAssociationWith('Replies')) {
            $threads->hasMany('Replies', ['dependent' => true]);
        }
        return $threads;
    }

    private function replies() {
        $replies = TableRegistry::exists('Replies') ? TableRegistry::get('Replies') : TableRegistry::get('Replies', ['className' => SqliteNoAliasTable::class]);
        if (!$replies->hasAssociationWith('Threads')) {
            $replies->belongsTo('Threads');
        }
        return $replies;
    }

    // count() with GROUP BY read the first group's COUNT(*) (2 replies of
    // thread 1) instead of the number of groups
    public function testCountWithGroupBy(): void {
        $query = $this->replies()->find()->select(['Replies.thread_id'])->groupBy('Replies.thread_id');
        $this->assertSame(2, $query->count()); // v1.4.0: 2 by chance, see below

        $this->_db->executeStatement("INSERT INTO replies (thread_id, body) VALUES (3, 'r4')");
        TableRegistry::clear();
        $query = $this->replies()->find()->select(['Replies.thread_id'])->groupBy('Replies.thread_id');
        $this->assertSame(3, $query->count()); // v1.4.0: 2

        $having = $this->replies()->find()->select(['Replies.thread_id', 'total' => 'COUNT(*)'])
            ->groupBy('Replies.thread_id')->having('COUNT(*) > 1');
        $this->assertSame(1, $having->count());

        $this->assertSame(4, $this->replies()->find()->count());
    }

    // count() with a counter on an aggregated query: the counter got the
    // nata_count wrapper, where the table's alias does not exist (Proximity's
    // counter failed with "Unknown column 'Sessions.latitude'")
    public function testCounterOnAggregatedQueryCountsTheQueryItself(): void {
        $this->_db->executeStatement("INSERT INTO replies (thread_id, body) VALUES (3, 'r4')");
        TableRegistry::clear();
        $query = $this->replies()->find()->select(['Replies.thread_id'])
            ->groupBy('Replies.thread_id')->having('COUNT(*) > 1')
            ->counter(function ($q) {
                $q->select('COUNT(*) OVER()')->groupBy('Replies.thread_id')->limit(1);
                $total = $q->fetchColumn();
                return $total !== false ? (int)$total : 0;
            });
        $this->assertSame(1, $query->count());

        // A counter that gives up still gets the row count, not the first group's size
        $query = $this->replies()->find()->select(['Replies.thread_id'])
            ->groupBy('Replies.thread_id')
            ->counter(function ($q) {
                return null;
            });
        $this->assertSame(3, $query->count());
    }

    // get() with a cache and no key: the key was only the primary key, so a
    // get() with a scope read the row a get() without it had cached
    public function testGetCacheKeyIncludesConditions(): void {
        $path = TMP . 'cache' . DS . 'association_fixes' . DS;
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }
        Cache::config('association_fixes', ['engine' => 'File', 'path' => $path, 'duration' => 60, 'prefix' => 'af_' . self::$_count . '_']);

        $threads = $this->threads();
        $this->assertSame('a', $threads->get(1, ['cache' => 'association_fixes'])->title);

        $this->expectException(RecordNotFoundException::class);
        $threads->get(1, ['cache' => 'association_fixes', 'conditions' => ['Threads.account_id' => 2]]);
    }

    public function testGetCacheWithClosureNeedsAKey(): void {
        Cache::config('association_fixes_closure', ['engine' => 'File', 'path' => TMP . 'cache' . DS, 'duration' => 60]);
        $this->expectException(\InvalidArgumentException::class);
        $this->threads()->get(1, ['cache' => 'association_fixes_closure', 'contain' => ['Replies' => fn ($q) => $q]]);
    }

    // The batched contain grouped the children by the foreign key, which a
    // builder selecting other fields left out: no children at all
    public function testContainSelectWithoutForeignKey(): void {
        $threads = $this->threads()->find()
            ->contain(['Replies' => fn ($q) => $q->select(['Replies.id', 'Replies.body'])])
            ->order(['Threads.id' => 'ASC'])
            ->all();

        $counts = [];
        foreach ($threads as $thread) {
            $counts[$thread->title] = count($thread->replies->toArray());
        }
        $this->assertSame(['a' => 2, 'b' => 1, 'c' => 0], $counts); // v1.4.0: 0, 0, 0
    }

    // Association::deleteAll() and updateAll() gave a TypeError
    public function testAssociationDeleteAll(): void {
        $replies = $this->threads()->Replies;
        $this->assertSame(1, $replies->deleteAll(['Replies.body' => 'r1']));
        $this->assertSame(2, (int)$this->_db->fetchOne('SELECT COUNT(*) FROM replies'));

        // Without conditions nothing is deleted (Table::deleteAll() refuses [])
        $this->assertFalse($replies->deleteAll([]));
    }

    public function testAssociationConditions(): void {
        $this->_db->executeStatement('CREATE TABLE notes (id INTEGER PRIMARY KEY AUTOINCREMENT, thread_id INTEGER, kind VARCHAR(10))');
        $this->_db->executeStatement("INSERT INTO notes (thread_id, kind) VALUES (1, 'a'), (1, 'b'), (2, 'a')");
        $notes = $this->threads()->hasMany('Notes', ['conditions' => ['Notes.kind' => 'a']]);

        $this->assertSame(1, $notes->deleteAll(['Notes.thread_id' => 1]));
        $this->assertSame(['b', 'a'], $this->_db->fetchFirstColumn('SELECT kind FROM notes ORDER BY id'));
    }

    // Saving with a nested belongsTo unset the foreign key on the entity, so
    // the Model.afterSave listeners (CounterCache) saw it as null
    public function testNestedBelongsToKeepsForeignKey(): void {
        $replies = $this->replies();
        $seen = 'not called';
        $replies->eventManager()->on('Model.afterSave', function ($event) use (&$seen) {
            $seen = $event->data('entity')->get('thread_id');
        });

        $reply = $replies->save(['body' => 'n', 'thread' => ['title' => 'novo', 'account_id' => 1]]);

        $this->assertSame(4, (int)$this->_db->fetchOne("SELECT thread_id FROM replies WHERE body = 'n'"));
        $this->assertSame(4, (int)$reply->thread_id); // v1.4.0: null
        $this->assertSame(4, (int)$seen); // v1.4.0: null
    }

    // Saving a single child set the shared association's save strategy to false
    public function testSingleHasManySaveKeepsCompareStrategy(): void {
        $threads = $this->threads();
        $threads->save(['id' => 1, 'replies' => ['body' => 'r5']]);

        // The single record did not remove the other children...
        $this->assertSame(3, (int)$this->_db->fetchOne('SELECT COUNT(*) FROM replies WHERE thread_id = 1'));
        // ...and the strategy is still there for the next save
        $this->assertSame('compare', $threads->Replies->saveStrategy()); // v1.4.0: false

        $keep = (int)$this->_db->fetchOne("SELECT id FROM replies WHERE body = 'r5'");
        $threads->save(['id' => 1, 'replies' => [['id' => $keep, 'body' => 'r5']]]);
        $this->assertSame(1, (int)$this->_db->fetchOne('SELECT COUNT(*) FROM replies WHERE thread_id = 1'));
    }

    // A position reserved by where('x = ?') joined the parameters only when it
    // was filled, after the parameters of conditions added later
    public function testReservedParameterOrder(): void {
        $query = (new DatabaseQuery(ConnectionManager::get($this->_name)))
            ->select('T.title')
            ->from('threads', 'T')
            ->where('T.title = ?')
            ->andWhere(['T.account_id' => 1])
            ->addParams('b');

        $this->assertSame(['b', 1], array_values($query->getParameterManager()->getPrepared(true))); // v1.4.0: [1, 'b']
        $this->assertSame([['title' => 'b']], $query->fetchAll());
    }

}

/**
 * Table whose UPDATE has no alias: SQLite has no "UPDATE replies Replies",
 * which the ORM writes for MySQL.
 */
class SqliteNoAliasTable extends \Nata\ORM\Table {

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
