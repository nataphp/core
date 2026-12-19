<?php
/**
 * NATAPHP – ORM: matching(), notMatching(), orMatching() and the OR/AND
 * groups of associations, as documented in docs/orm/queries.md.
 */

namespace Nata\Test\ORM;

use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

class MatchingTest extends TestCase {

    private static int $_count = 0;

    protected function setUp(): void {
        TableRegistry::clear();
        $name = 'matching_' . (++self::$_count);
        ConnectionManager::config($name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $name]);
        Configure::write('Database.config', $name);
        $db = ConnectionManager::get($name)->getDoctrineConnection();

        $db->executeStatement('CREATE TABLE authors (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50))');
        $db->executeStatement('CREATE TABLE posts (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER, title VARCHAR(50), published INTEGER)');
        $db->executeStatement('CREATE TABLE comments (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER, post_id INTEGER, body VARCHAR(50))');

        // Ana: two posts and a comment; Bruno: only a comment; Carla: nothing
        $db->executeStatement("INSERT INTO authors (name) VALUES ('Ana'), ('Bruno'), ('Carla')");
        $db->executeStatement("INSERT INTO posts (author_id, title, published) VALUES (1, 'hello', 1), (1, 'draft', 0)");
        $db->executeStatement("INSERT INTO comments (author_id, post_id, body) VALUES (1, 1, 'mine'), (2, 1, 'nice')");
    }

    protected function authors() {
        $authors = TableRegistry::get('Authors');
        $authors->hasMany('Posts');
        $authors->hasMany('Comments');
        $posts = TableRegistry::get('Posts');
        $posts->belongsTo('Authors');
        $posts->hasMany('Comments');
        return $authors;
    }

    private function names($query): array {
        $names = [];
        foreach ($query->order('Authors.id') as $author) {
            $names[] = $author->name;
        }
        return $names;
    }

    public function testMatchingKeepsRowsWithAnAssociatedRecordOnce(): void {
        // Ana has two posts and comes back once: an IN () subquery, not a JOIN
        $this->assertSame(['Ana'], $this->names($this->authors()->find()->matching('Posts')));
    }

    public function testMatchingWithABuilder(): void {
        $query = $this->authors()->find()->matching('Posts', function ($query) {
            return $query->where(['Posts.published' => 0]);
        });
        $this->assertSame(['Ana'], $this->names($query));

        $query = $this->authors()->find()->matching('Posts', fn($query) => $query->where(['Posts.title' => 'none']));
        $this->assertSame([], $this->names($query));
    }

    public function testNotMatching(): void {
        $this->assertSame(['Bruno', 'Carla'], $this->names($this->authors()->find()->notMatching('Posts')));
    }

    public function testAListOfAssociationsMustAllMatch(): void {
        $query = $this->authors()->find()->matching(['Posts', 'Comments']);
        $this->assertSame(['Ana'], $this->names($query));
    }

    public function testAnOrGroupMatchesAnyOfTheAssociations(): void {
        $query = $this->authors()->find()->matching(['OR' => ['Posts', 'Comments']]);
        $this->assertSame(['Ana', 'Bruno'], $this->names($query));
    }

    public function testAnOrGroupWithBuilders(): void {
        $query = $this->authors()->find()->matching(['OR' => [
            'Posts' => fn($query) => $query->where(['Posts.title' => 'none']),
            'Comments' => fn($query) => $query->where(['Comments.body' => 'nice']),
        ]]);
        $this->assertSame(['Bruno'], $this->names($query));
    }

    public function testAnOrGroupWithNestedAssociationsAndOptions(): void {
        // the forms the maismls queries use: dots and an options array
        $query = $this->authors()->find()->matching(['OR' => [
            'Posts.Comments' => fn($query) => $query->where(['Comments.body' => 'none']),
            'Comments' => ['builder' => fn($query) => $query->where(['Comments.body' => 'nice'])],
        ]]);
        $this->assertSame(['Bruno'], $this->names($query));

        $query = $this->authors()->find()->matching(['OR' => [
            'Posts.Comments' => fn($query) => $query->where(['Comments.body' => 'mine']),
            'Comments' => ['builder' => fn($query) => $query->where(['Comments.body' => 'none'])],
        ]]);
        $this->assertSame(['Ana'], $this->names($query));
    }

    public function testOrMatchingAddsAnAlternative(): void {
        $query = $this->authors()->find()->matching('Posts')->orMatching('Comments');
        $this->assertSame(['Ana', 'Bruno'], $this->names($query));
    }

    public function testOrNotMatching(): void {
        // has a post, or has no comment
        $query = $this->authors()->find()->matching('Posts')->orNotMatching('Comments');
        $this->assertSame(['Ana', 'Carla'], $this->names($query));
    }

    public function testMatchingCombinesWithWhere(): void {
        $query = $this->authors()->find()->where(['Authors.name !=' => 'Ana'])->matching('Comments');
        $this->assertSame(['Bruno'], $this->names($query));
    }

    public function testNestedMatchingWithDots(): void {
        // authors with a post that has a comment
        $this->assertSame(['Ana'], $this->names($this->authors()->find()->matching('Posts.Comments')));
    }

    public function testMatchingABelongsTo(): void {
        $this->authors();
        $posts = TableRegistry::get('Posts')->find()
            ->matching('Authors', fn($query) => $query->where(['Authors.name' => 'Ana']))
            ->order('Posts.id');
        $titles = [];
        foreach ($posts as $post) {
            $titles[] = $post->title;
        }
        $this->assertSame(['hello', 'draft'], $titles);
    }

    private function postsWithTags() {
        $db = ConnectionManager::get(Configure::read('Database.config'))->getDoctrineConnection();
        $db->executeStatement('CREATE TABLE tags (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50))');
        // the default junction table: singular source + target, not alphabetical
        $db->executeStatement('CREATE TABLE post_tags (id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INTEGER, tag_id INTEGER)');
        $db->executeStatement("INSERT INTO tags (name) VALUES ('php'), ('sql')");
        $db->executeStatement('INSERT INTO post_tags (post_id, tag_id) VALUES (1, 1), (1, 2), (2, 2)');
        $this->authors();
        $posts = TableRegistry::get('Posts');
        $posts->belongsToMany('Tags');
        return $posts;
    }

    private function titles($query): array {
        $titles = [];
        foreach ($query->order('Posts.id') as $post) {
            $titles[] = $post->title;
        }
        return $titles;
    }

    public function testMatchingABelongsToMany(): void {
        $posts = $this->postsWithTags();
        $this->assertSame(['hello', 'draft'], $this->titles($posts->find()->matching('Tags')));
        $this->assertSame(['hello'], $this->titles($posts->find()->matching('Tags', fn($query) => $query->where(['Tags.name' => 'php']))));
        $this->assertSame([], $this->titles($posts->find()->notMatching('Tags')));
    }

    public function testMatchingABelongsToManyWithAnEntity(): void {
        $posts = $this->postsWithTags();
        $php = TableRegistry::get('Tags')->get(1);
        $this->assertSame(['hello'], $this->titles($posts->find()->matching('Tags', $php)));
        $this->assertSame(['draft'], $this->titles($posts->find()->notMatching('Tags', $php)));
    }

    public function testNotMatchingABelongsToKeepsRowsWithoutTheForeignKey(): void {
        $this->authors();
        ConnectionManager::get(Configure::read('Database.config'))->getDoctrineConnection()
            ->executeStatement("INSERT INTO posts (author_id, title, published) VALUES (NULL, 'orphan', 1)");
        $posts = TableRegistry::get('Posts');
        $this->assertSame(['orphan'], $this->titles($posts->find()->notMatching('Authors')));
        $this->assertSame(['orphan'], $this->titles($posts->find()->notMatching('Authors', fn($query) => $query->where(['Authors.name' => 'Ana']))));
    }

    public function testAPrimaryKeyOtherThanId(): void {
        $db = ConnectionManager::get(Configure::read('Database.config'))->getDoctrineConnection();
        $db->executeStatement('CREATE TABLE countries (code VARCHAR(2) PRIMARY KEY, name VARCHAR(50))');
        $db->executeStatement('CREATE TABLE cities (id INTEGER PRIMARY KEY AUTOINCREMENT, country_id VARCHAR(2), name VARCHAR(50))');
        $db->executeStatement("INSERT INTO countries (code, name) VALUES ('pt', 'Portugal'), ('es', 'Spain'), ('fr', 'France')");
        $db->executeStatement("INSERT INTO cities (country_id, name) VALUES ('pt', 'Lisboa'), ('pt', 'Porto'), ('es', 'Madrid')");

        $countries = TableRegistry::get('Countries', ['className' => CountriesTable::class]);
        $countries->hasMany('Cities', ['foreignKey' => 'country_id']);
        $cities = TableRegistry::get('Cities');
        $cities->belongsTo('Countries', ['foreignKey' => 'country_id']);

        $names = fn($query) => array_map(fn($row) => $row->name, iterator_to_array($query->order('name')));
        $this->assertSame(['Portugal', 'Spain'], $names($countries->find()->matching('Cities')));
        $this->assertSame(['France'], $names($countries->find()->notMatching('Cities')));
        $this->assertSame(['Lisboa', 'Porto'], $names($cities->find()->matching('Countries', fn($query) => $query->where(['Countries.name' => 'Portugal']))));

        // a natural key given on insert is kept, not replaced by lastInsertId()
        $italy = $countries->save($countries->newEntity(['code' => 'it', 'name' => 'Italy']));
        $this->assertSame('it', $italy->code);
        $this->assertSame('Italy', $countries->get('it')->name);

        // contain uses the declared key too
        $portugal = $countries->find()->where(['Countries.code' => 'pt'])->contain('Cities')->first();
        $this->assertCount(2, $portugal->cities);
        $lisboa = $cities->find()->where(['Cities.name' => 'Lisboa'])->contain('Countries')->first();
        $this->assertSame('Portugal', $lisboa->country->name);
    }

    public function testThePrimaryKeyIsIdWithoutReadingTheSchema(): void {
        $authors = $this->authors();
        $this->assertSame('id', $authors->primaryKey());
        // a table that does not exist: reading its schema would throw
        $this->assertSame('id', TableRegistry::get('NoSuchThings')->primaryKey());
        $this->assertSame('code', TableRegistry::get('Countries', ['className' => CountriesTable::class])->primaryKey());
    }

    public function testTwoPolymorphicHasOneOnTheSameTableAreToldApart(): void {
        $db = ConnectionManager::get(Configure::read('Database.config'))->getDoctrineConnection();
        $db->executeStatement('CREATE TABLE files (id INTEGER PRIMARY KEY AUTOINCREMENT, attached_to_id INTEGER, attached_to_model VARCHAR(50), attached_to_association VARCHAR(50), name VARCHAR(50))');
        // Ana's cover was saved before her logo; Bruno has only a cover
        $db->executeStatement("INSERT INTO files (attached_to_id, attached_to_model, attached_to_association, name) VALUES (1, 'Authors', 'Cover', 'ana-cover'), (1, 'Authors', 'Logo', 'ana-logo'), (2, 'Authors', 'Cover', 'bruno-cover')");

        $authors = $this->authors();
        foreach (['Logo', 'Cover'] as $name) {
            $authors->hasOne($name, [
                'className' => 'Files',
                'polymorphic' => true,
                'foreignKey' => 'attached_to_id',
                'foreignModel' => 'attached_to_model',
                'foreignAssociationName' => 'attached_to_association',
            ]);
        }

        $rows = $authors->find()->contain(['Logo', 'Cover'])->order('Authors.id')->toArray();
        $this->assertSame('ana-logo', $rows[0]->logo->name);
        $this->assertSame('ana-cover', $rows[0]->cover->name);
        $this->assertNull($rows[1]->logo);
        $this->assertSame('bruno-cover', $rows[1]->cover->name);

        // per row (not batched) and matching follow the same rule
        $ana = $authors->find()->where(['Authors.id' => 1])->contain(['Logo' => fn($query) => $query->limit(1)])->first();
        $this->assertSame('ana-logo', $ana->logo->name);
        $this->assertSame(['Ana'], $this->names($authors->find()->matching('Logo')));
        $this->assertSame(['Bruno', 'Carla'], $this->names($authors->find()->notMatching('Logo')));
    }

    public function testCountWithMatching(): void {
        $this->assertSame(2, $this->authors()->find()->matching(['OR' => ['Posts', 'Comments']])->count());
    }

    public function testNotMatchingIgnoresANullForeignKey(): void {
        // a comment with no author made NOT IN () false for every author
        ConnectionManager::get(Configure::read('Database.config'))->getDoctrineConnection()
            ->executeStatement("INSERT INTO comments (author_id, post_id, body) VALUES (NULL, 1, 'anon')");
        $this->assertSame(['Carla'], $this->names($this->authors()->find()->notMatching('Comments')));
    }
}

/**
 * A table whose primary key is not `id`.
 */
class CountriesTable extends \Nata\ORM\Table {

    protected $_primaryKey = 'code';
}
