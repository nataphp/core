<?php
/**
 * NATAPHP – ORM: contain() and save() of belongsTo, hasOne, hasMany and
 * belongsToMany, and the save strategies of a hasMany.
 */

namespace Nata\Test\ORM;

use Nata\ORM\Entity;
use Nata\ORM\ResultSet;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

class AssociationsTest extends OrmTestCase {

    protected function schema(): array {
        return [
            'CREATE TABLE authors (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50))',
            'CREATE TABLE profiles (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER, bio VARCHAR(50))',
            'CREATE TABLE posts (id INTEGER PRIMARY KEY AUTOINCREMENT, author_id INTEGER NULL, title VARCHAR(50), published INTEGER DEFAULT 0)',
            'CREATE TABLE comments (id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INTEGER NULL, body VARCHAR(50))',
            'CREATE TABLE tags (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50))',
            'CREATE TABLE post_tags (id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INTEGER, tag_id INTEGER, position INTEGER NULL)',
            "INSERT INTO authors (name) VALUES ('Ana'), ('Bruno')",
            "INSERT INTO profiles (author_id, bio) VALUES (1, 'writer')",
            "INSERT INTO posts (author_id, title, published) VALUES (1, 'one', 1), (1, 'two', 0), (NULL, 'orphan', 1)",
            "INSERT INTO comments (post_id, body) VALUES (1, 'first'), (1, 'second'), (2, 'third')",
            "INSERT INTO tags (name) VALUES ('php'), ('sql'), ('css')",
            'INSERT INTO post_tags (post_id, tag_id, position) VALUES (1, 1, 2), (1, 2, 1), (2, 2, 1)',
        ];
    }

    private function tables(array $postsComments = []): array {
        $authors = TableRegistry::get('Authors');
        $posts = TableRegistry::get('Posts');
        $authors->hasOne('Profiles');
        $authors->hasMany('Posts', ['sort' => ['Posts.id' => 'ASC']]);
        $authors->hasMany('PublishedPosts', ['className' => 'Posts', 'conditions' => ['PublishedPosts.published' => 1]]);
        $posts->belongsTo('Authors');
        $posts->hasMany('Comments', $postsComments + ['sort' => ['Comments.id' => 'ASC']]);
        $posts->belongsToMany('Tags', ['sort' => ['Tags.id' => 'ASC']]);
        $posts->belongsToMany('LinkedTags', ['className' => 'Tags', 'through' => 'PostTags', 'targetForeignKey' => 'tag_id', 'sort' => ['LinkedTags.id' => 'ASC']]);
        $authors->hasMany('Drafts', ['className' => 'Posts', 'conditions' => ['Drafts.published' => 0]]);
        $authors->hasOne('Writers', ['className' => 'Profiles', 'conditions' => ['Writers.bio' => 'writer']]);
        $posts->belongsTo('Anas', ['className' => 'Authors', 'foreignKey' => 'author_id', 'conditions' => ['Anas.name' => 'Ana']]);
        $posts->belongsToMany('SqlTags', ['className' => 'Tags', 'targetForeignKey' => 'tag_id', 'joinTable' => 'post_tags', 'conditions' => ['SqlTags.name' => 'sql']]);
        return [$authors, $posts];
    }

    public function testContainBelongsTo(): void {
        [, $posts] = $this->tables();
        $rows = $posts->find()->contain('Authors')->order('Posts.id')->toArray();
        $this->assertSame('Ana', $rows[0]->author->name);
        $this->assertSame('Ana', $rows[1]->author->name);
        $this->assertNull($rows[2]->author);
    }

    public function testContainHasOne(): void {
        [$authors] = $this->tables();
        $rows = $authors->find()->contain('Profiles')->order('Authors.id')->toArray();
        $this->assertSame('writer', $rows[0]->profile->bio);
        $this->assertNull($rows[1]->profile);
    }

    public function testContainHasManyIsAResultSet(): void {
        [$authors] = $this->tables();
        $rows = $authors->find()->contain('Posts')->order('Authors.id')->toArray();
        $this->assertInstanceOf(ResultSet::class, $rows[0]->posts);
        $this->assertCount(2, $rows[0]->posts);
        $this->assertSame(['one', 'two'], $this->column($rows[0]->posts, 'title'));
        $this->assertCount(0, $rows[1]->posts);
    }

    public function testContainWithABuilder(): void {
        [$authors] = $this->tables();
        $author = $authors->find()->contain('Posts', fn($query) => $query->where(['Posts.published' => 0]))->where(['Authors.id' => 1])->first();
        $this->assertSame(['two'], $this->column($author->posts, 'title'));
    }

    public function testTheConditionsOfAnAssociationApplyInContain(): void {
        [$authors] = $this->tables();
        $author = $authors->find()->contain('PublishedPosts')->where(['Authors.id' => 1])->first();
        $this->assertSame(['one'], $this->column($author->published_posts, 'title'));
    }

    public function testTheConditionsOfAnAssociationApplyInMatching(): void {
        [$authors] = $this->tables();
        $this->db->executeStatement('UPDATE posts SET published = 0');
        $this->assertSame([], $this->column($authors->find()->matching('PublishedPosts'), 'name'));
        $this->assertSame(['Ana'], $this->column($authors->find()->matching('Posts'), 'name'));
    }

    public function testTheConditionsOfEveryKindOfAssociationApplyInMatching(): void {
        [$authors, $posts] = $this->tables();
        $this->assertSame(['Ana'], $this->column($authors->find()->matching('Writers'), 'name'));
        $this->db->executeStatement("UPDATE profiles SET bio = 'poet'");
        $this->assertSame([], $this->column($authors->find()->matching('Writers'), 'name'));

        $this->db->executeStatement("UPDATE posts SET author_id = 2 WHERE id = 2");
        $this->assertSame(['one'], $this->column($posts->find()->matching('Anas'), 'title'));
        $this->assertSame(['one', 'two'], $this->column($posts->find()->matching('SqlTags')->order('Posts.id'), 'title'));
        $this->db->executeStatement('DELETE FROM post_tags WHERE tag_id = 2 AND post_id = 1');
        $this->assertSame(['two'], $this->column($posts->find()->matching('SqlTags'), 'title'));
        $this->assertSame(['one', 'orphan'], $this->column($posts->find()->notMatching('SqlTags')->order('Posts.id'), 'title'));
    }

    public function testTheConditionsOfAnAssociationApplyInAJoin(): void {
        [, $posts] = $this->tables();
        $this->db->executeStatement("UPDATE posts SET author_id = 2 WHERE id = 2");
        $this->assertSame(['one'], $this->column($posts->find()->innerJoinWith('Anas')->order('Posts.id'), 'title'));

        $rows = $posts->find()->leftJoinWith('Anas')->order('Posts.id')->toArray();
        $this->assertSame('Ana', $rows[0]->ana->name);
        $this->assertNull($rows[1]->ana);
    }

    // The junction row is in _joinData only when the association names its table with "through"
    public function testContainBelongsToManyWithTheJunctionData(): void {
        [, $posts] = $this->tables();
        $post = $posts->find()->contain('LinkedTags')->where(['Posts.id' => 1])->first();
        $this->assertSame(['php', 'sql'], $this->column($post->linked_tags, 'name'));
        $this->assertEquals(2, $post->linked_tags->toArray()[0]->_joinData->position);

        $post = $posts->find()->contain('Tags')->where(['Posts.id' => 1])->first();
        $this->assertNull($post->tags->toArray()[0]->_joinData);
    }

    public function testNestedContain(): void {
        [$authors] = $this->tables();
        $author = $authors->find()->contain(['Posts.Comments', 'Posts.Tags', 'Profiles'])->where(['Authors.id' => 1])->first();
        $posts = $author->posts->toArray();
        $this->assertSame(['first', 'second'], $this->column($posts[0]->comments, 'body'));
        $this->assertSame(['third'], $this->column($posts[1]->comments, 'body'));
        $this->assertSame(['sql'], $this->column($posts[1]->tags, 'name'));
        $this->assertSame('writer', $author->profile->bio);
    }

    public function testContainKeepsTheMainRowsAndTheirOrder(): void {
        [$authors] = $this->tables();
        $query = $authors->find()->contain('Posts')->order(['Authors.name' => 'DESC']);
        $this->assertSame(['Bruno', 'Ana'], $this->column($query, 'name'));
        $this->assertSame(2, $query->count());
    }

    public function testSaveHasManyInsertsTheChildrenWithTheForeignKey(): void {
        [$authors] = $this->tables();
        $author = $authors->newEntity(['name' => 'Carla', 'posts' => [['title' => 'c1'], ['title' => 'c2']]]);
        $authors->save($author);
        $this->assertSame([(string)$author->id, (string)$author->id], array_map('strval', $this->dbColumn("SELECT author_id FROM posts WHERE title IN ('c1', 'c2')")));
    }

    public function testSaveBelongsToSavesTheParentFirst(): void {
        [, $posts] = $this->tables();
        $post = $posts->save($posts->newEntity(['title' => 'new', 'author' => ['name' => 'Duarte']]));
        $authorId = $this->db->fetchOne("SELECT id FROM authors WHERE name = 'Duarte'");
        $this->assertEquals($authorId, $this->db->fetchOne('SELECT author_id FROM posts WHERE id = ?', [$post->id]));
    }

    public function testSaveHasOne(): void {
        [$authors] = $this->tables();
        $author = $authors->save($authors->newEntity(['name' => 'Eva', 'profile' => ['bio' => 'poet']]));
        $this->assertEquals($author->id, $this->db->fetchOne("SELECT author_id FROM profiles WHERE bio = 'poet'"));
    }

    public function testSaveBelongsToManyWritesTheJunction(): void {
        [, $posts] = $this->tables();
        $post = $posts->get(3);
        $post->set('tags', [$posts->Tags->target()->get(3), ['name' => 'js']]);
        $posts->save($post);

        $this->assertSame(['css', 'js'], $this->dbColumn('SELECT t.name FROM post_tags pt JOIN tags t ON t.id = pt.tag_id WHERE pt.post_id = 3 ORDER BY t.id'));
    }

    public function testSaveBelongsToManyWithFewerTagsRemovesTheirLinksOnly(): void {
        [, $posts] = $this->tables();
        $post = $posts->find()->contain('Tags')->where(['Posts.id' => 1])->first();
        $post->set('tags', [$post->tags->toArray()[1]]);
        $posts->save($post);

        $this->assertSame(['2'], array_map('strval', $this->dbColumn('SELECT tag_id FROM post_tags WHERE post_id = 1')));
        $this->assertSame(3, (int)$this->db->fetchOne('SELECT COUNT(*) FROM tags'));
    }

    public function testCompareDeletesTheMissingChildrenOfADependentHasMany(): void {
        [, $posts] = $this->tables(['dependent' => true]);
        $post = $posts->find()->contain('Comments')->where(['Posts.id' => 1])->first();
        $post->set('comments', [$post->comments->toArray()[0], ['body' => 'added']]);
        $posts->save($post);

        $this->assertSame(['first', 'third', 'added'], $this->dbColumn('SELECT body FROM comments ORDER BY id'));
    }

    public function testCompareUnlinksTheMissingChildrenOfANonDependentHasMany(): void {
        [, $posts] = $this->tables(['dependent' => false]);
        $post = $posts->find()->contain('Comments')->where(['Posts.id' => 1])->first();
        $post->set('comments', [$post->comments->toArray()[0]]);
        $posts->save($post);

        $this->assertSame(['first' => '1', 'second' => null, 'third' => '2'], array_map(fn($v) => $v === null ? null : (string)$v, $this->db->fetchAllKeyValue('SELECT body, post_id FROM comments ORDER BY id')));
    }

    public function testAppendKeepsTheExistingChildren(): void {
        [, $posts] = $this->tables(['dependent' => true, 'saveStrategy' => 'append']);
        $post = $posts->get(1);
        $post->set('comments', [['body' => 'added']]);
        $posts->save($post);

        $this->assertSame(['first', 'second', 'added'], $this->dbColumn('SELECT body FROM comments WHERE post_id = 1 ORDER BY id'));
    }

    public function testReplaceDeletesEveryChildAndInsertsTheNewOnes(): void {
        [, $posts] = $this->tables(['dependent' => true, 'saveStrategy' => 'replace']);
        $post = $posts->get(1);
        $post->set('comments', [['body' => 'only']]);
        $posts->save($post);

        $this->assertSame(['only'], $this->dbColumn('SELECT body FROM comments WHERE post_id = 1'));
        $this->assertSame(['third'], $this->dbColumn('SELECT body FROM comments WHERE post_id = 2'));
    }

    public function testAssociatedFalseSavesOnlyTheEntity(): void {
        [$authors] = $this->tables();
        $authors->save($authors->newEntity(['name' => 'Filipa', 'posts' => [['title' => 'skipped']]]), ['associated' => false]);
        $this->assertSame(0, (int)$this->db->fetchOne("SELECT COUNT(*) FROM posts WHERE title = 'skipped'"));
        $this->assertSame(1, (int)$this->db->fetchOne("SELECT COUNT(*) FROM authors WHERE name = 'Filipa'"));
    }

    public function testDeleteDoesNotCascade(): void {
        [$authors] = $this->tables();
        $authors->delete($authors->get(1));
        $this->assertSame(2, (int)$this->db->fetchOne('SELECT COUNT(*) FROM posts WHERE author_id = 1'));
    }

    public function testAnAssociationIsReachableAsAProperty(): void {
        [$authors] = $this->tables();
        $this->assertInstanceOf(Table::class, $authors->Posts->target());
        $this->assertSame('posts', $authors->Posts->propertyName());
        $this->assertSame('profile', $authors->Profiles->propertyName());
    }
}
