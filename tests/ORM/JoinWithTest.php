<?php
/**
 * NATAPHP – ORM: innerJoinWith() and leftJoinWith(), as documented in
 * docs/orm/queries.md.
 */

namespace Nata\Test\ORM;

use LogicException;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

class JoinWithTest extends TestCase {

    private static int $_count = 0;

    protected function setUp(): void {
        TableRegistry::clear();
        $name = 'join_with_' . (++self::$_count);
        ConnectionManager::config($name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $name]);
        Configure::write('Database.config', $name);
        $db = ConnectionManager::get($name)->getDoctrineConnection();

        $db->executeStatement('CREATE TABLE authors (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50), active INTEGER)');
        $db->executeStatement('CREATE TABLE posts (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER NULL, title VARCHAR(50))');
        $db->executeStatement('CREATE TABLE comments (id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INTEGER, body VARCHAR(50))');
        $db->executeStatement('CREATE TABLE files (id INTEGER PRIMARY KEY AUTOINCREMENT, attached_to_id INTEGER, attached_to_model VARCHAR(50), attached_to_association VARCHAR(50), name VARCHAR(50))');

        // Bruno (active) wrote "zeta", Ana (inactive) wrote "alpha", nobody wrote "orphan"
        $db->executeStatement("INSERT INTO authors (name, active) VALUES ('Bruno', 1), ('Ana', 0)");
        $db->executeStatement("INSERT INTO posts (author_id, title) VALUES (1, 'zeta'), (2, 'alpha'), (NULL, 'orphan')");
        $db->executeStatement("INSERT INTO comments (post_id, body) VALUES (1, 'a'), (1, 'b')");
        $db->executeStatement("INSERT INTO files (attached_to_id, attached_to_model, attached_to_association, name) VALUES (1, 'Authors', 'Cover', 'bruno-cover'), (1, 'Authors', 'Logo', 'bruno-logo')");
    }

    private function posts() {
        $authors = TableRegistry::get('Authors');
        foreach (['Logo', 'Cover'] as $name) {
            $authors->hasOne($name, [
                'className' => 'Files',
                'polymorphic' => true,
                'foreignKey' => 'attached_to_id',
                'foreignModel' => 'attached_to_model',
                'foreignAssociationName' => 'attached_to_association',
            ]);
        }
        $posts = TableRegistry::get('Posts');
        $posts->belongsTo('Authors');
        $posts->hasMany('Comments');
        return $posts;
    }

    private function titles($query): array {
        $titles = [];
        foreach ($query as $post) {
            $titles[] = $post->title;
        }
        return $titles;
    }

    public function testInnerJoinSortsByTheAssociationAndLoadsIt(): void {
        $posts = $this->posts()->find()->innerJoinWith('Authors')->order(['Authors.name' => 'ASC'])->toArray();

        $this->assertSame(['alpha', 'zeta'], array_map(fn($post) => $post->title, $posts));
        $this->assertSame('Ana', $posts[0]->author->name);
        $this->assertSame('Bruno', $posts[1]->author->name);
        $this->assertFalse($posts[0]->author->isDirty());
        // the joined columns are only on the association, not on the post
        $this->assertFalse($posts[0]->has('Authors__name'));
    }

    public function testInnerJoinFiltersByTheAssociation(): void {
        $query = $this->posts()->find()->innerJoinWith('Authors')->where(['Authors.active' => 1]);
        $this->assertSame(['zeta'], $this->titles($query));
    }

    public function testExtraJoinConditions(): void {
        $query = $this->posts()->find()->innerJoinWith('Authors', ['Authors.active' => 0]);
        $this->assertSame(['alpha'], $this->titles($query));
    }

    public function testLeftJoinKeepsRowsWithoutTheAssociation(): void {
        $posts = $this->posts()->find()->leftJoinWith('Authors')->order(['Posts.id' => 'ASC'])->toArray();

        $this->assertSame(['zeta', 'alpha', 'orphan'], array_map(fn($post) => $post->title, $posts));
        $this->assertNull($posts[2]->author);
    }

    public function testCountAndFirst(): void {
        $this->assertSame(2, $this->posts()->find()->innerJoinWith('Authors')->count());
        $this->assertSame(3, $this->posts()->find()->leftJoinWith('Authors')->count());

        $post = $this->posts()->find()->innerJoinWith('Authors')->where(['Authors.name' => 'Ana'])->first();
        $this->assertSame('alpha', $post->title);
        $this->assertSame('Ana', $post->author->name);
    }

    public function testAnExplicitSelectStillLoadsTheAssociation(): void {
        $post = $this->posts()->find()->select(['Posts.id', 'Posts.title'])->innerJoinWith('Authors')->where(['Authors.name' => 'Bruno'])->first();
        $this->assertSame('zeta', $post->title);
        $this->assertSame('Bruno', $post->author->name);
    }

    public function testWorksWithContainAndMatching(): void {
        $posts = $this->posts()->find()
            ->innerJoinWith('Authors')
            ->contain('Comments')
            ->matching('Comments')
            ->toArray();

        $this->assertCount(1, $posts);
        $this->assertSame('Bruno', $posts[0]->author->name);
        $this->assertCount(2, $posts[0]->comments);
    }

    public function testAPolymorphicHasOneIsJoinedByModelAndName(): void {
        $this->posts();
        $authors = TableRegistry::get('Authors')->find()->leftJoinWith('Logo')->leftJoinWith('Cover')->order(['Authors.id' => 'ASC'])->toArray();

        $this->assertSame('bruno-logo', $authors[0]->logo->name);
        $this->assertSame('bruno-cover', $authors[0]->cover->name);
        $this->assertNull($authors[1]->logo);
    }

    public function testAHasManyCannotBeJoined(): void {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('only belongsTo and hasOne');
        $this->posts()->find()->innerJoinWith('Comments');
    }
}
