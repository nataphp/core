<?php
/**
 * NATAPHP – Entity::duplicate(): a copy saved as a new record, with or without
 * its associations.
 */

namespace Nata\Test\ORM;

use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

class EntityDuplicateTest extends TestCase {

    private static int $_count = 0;

    private \Doctrine\DBAL\Connection $_db;

/**
 * Products (belongsTo Categories, hasMany Pictures, hasOne Specs, belongsToMany
 * Tags); Pictures hasMany Notes. Product 1 has everything.
 *
 * @return void
 */
    protected function setUp(): void {
        TableRegistry::clear();
        $name = 'entity_duplicate_' . (++self::$_count);
        ConnectionManager::config($name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $name]);
        Configure::write('Database.config', $name);
        $this->_db = ConnectionManager::get($name)->getDoctrineConnection();

        foreach ([
            'CREATE TABLE categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50))',
            'CREATE TABLE products (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50), code VARCHAR(10) NULL, price INTEGER NULL, category_id INTEGER NULL, created DATETIME NULL, updated DATETIME NULL)',
            'CREATE UNIQUE INDEX products_code ON products (code)',
            'CREATE TABLE pictures (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER NULL, file VARCHAR(50))',
            'CREATE TABLE notes (id INTEGER PRIMARY KEY AUTOINCREMENT, picture_id INTEGER NULL, body VARCHAR(50))',
            'CREATE TABLE specs (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER NULL, weight INTEGER)',
            'CREATE TABLE tags (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50))',
            'CREATE TABLE product_tags (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER NOT NULL, tag_id INTEGER NOT NULL)',
            'CREATE UNIQUE INDEX product_tags_link ON product_tags (product_id, tag_id)',
            "INSERT INTO categories (name) VALUES ('Chairs')",
            "INSERT INTO products (name, code, price, category_id, created) VALUES ('Chair', 'C1', 50, 1, '2020-01-01 10:00:00')",
            "INSERT INTO pictures (product_id, file) VALUES (1, 'a.jpg'), (1, 'b.jpg')",
            "INSERT INTO notes (picture_id, body) VALUES (1, 'front')",
            'INSERT INTO specs (product_id, weight) VALUES (1, 7)',
            "INSERT INTO tags (name) VALUES ('wood'), ('red')",
            'INSERT INTO product_tags (product_id, tag_id) VALUES (1, 1), (1, 2)',
        ] as $sql) {
            $this->_db->executeStatement($sql);
        }

        $products = TableRegistry::get('Products');
        $products->belongsTo('Categories');
        $products->hasMany('Pictures');
        $products->hasOne('Specs');
        $products->belongsToMany('Tags');
        TableRegistry::get('Pictures')->hasMany('Notes');
    }

    private function _products() {
        return TableRegistry::get('Products');
    }

    private function _count(string $sql): int {
        return (int)$this->_db->fetchOne($sql);
    }

/**
 * Every value is inserted, also those nobody touched, and the original is not changed.
 *
 * @return void
 */
    public function testTheCopyInsertsEveryValue(): void {
        $original = $this->_products()->get(1);
        $copy = $original->duplicate();

        $this->assertInstanceOf(Entity::class, $copy);
        $this->assertNotSame($original, $copy);
        $this->assertNull($copy->get('id'));
        $this->assertTrue($copy->isNew());
        $this->assertTrue($copy->isDuplicate());
        $this->assertTrue($copy->isDirty('price'));

        $copy->set('code', 'C2');
        $this->assertNotFalse($this->_products()->save($copy));

        $row = $this->_db->fetchAssociative('SELECT * FROM products WHERE id = 2');
        $this->assertSame('Chair', $row['name']);
        $this->assertSame(50, (int)$row['price']);
        $this->assertSame(1, (int)$row['category_id']);
        $this->assertNotSame('2020-01-01 10:00:00', $row['created']);

        $this->assertSame(1, (int)$original->get('id'));
        $this->assertFalse($original->isNew());
        $this->assertFalse($original->isDuplicate());
        $this->assertSame('C1', $this->_db->fetchOne('SELECT code FROM products WHERE id = 1'));
    }

/**
 * A repeated unique value fails as a duplicate key: the copy never takes the place
 * of the row it came from (save() matches new entities by unique index by default).
 *
 * @return void
 */
    public function testARepeatedUniqueValueNeverOverwritesTheOriginal(): void {
        $copy = $this->_products()->get(1)->duplicate();
        $copy->set('name', 'Copy');

        try {
            $this->_products()->save($copy);
            $this->fail('Expected a duplicate key error');
        } catch (\Throwable $exception) {
            $this->assertStringContainsString('UNIQUE', $exception->getMessage());
        }

        $this->assertSame('Chair', $this->_db->fetchOne('SELECT name FROM products WHERE id = 1'));
        $this->assertSame(1, $this->_count('SELECT COUNT(*) FROM products'));
    }

/**
 * Without the option, loaded associations stay out of the copy.
 *
 * @return void
 */
    public function testNoAssociationsByDefault(): void {
        $original = $this->_products()->get(1, ['contain' => ['Pictures', 'Tags', 'Specs']]);
        $copy = $original->duplicate();
        $this->assertFalse($copy->has('pictures'));

        $copy->set('code', 'C2');
        $this->_products()->save($copy);

        $this->assertSame(0, $this->_count('SELECT COUNT(*) FROM pictures WHERE product_id = 2'));
        $this->assertSame(0, $this->_count('SELECT COUNT(*) FROM product_tags WHERE product_id = 2'));
        $this->assertSame(2, $this->_count('SELECT COUNT(*) FROM pictures WHERE product_id = 1'));
    }

/**
 * Named associations: hasMany and hasOne records are duplicated for the copy,
 * belongsToMany links are new links to the same records, belongsTo is the same record.
 *
 * @return void
 */
    public function testNamedAssociationsAreCopied(): void {
        $original = $this->_products()->get(1, ['contain' => ['Categories', 'Pictures', 'Specs', 'Tags']]);
        $copy = $original->duplicate(['associations' => ['Categories', 'Pictures', 'Specs', 'Tags']]);
        $copy->set('code', 'C2');
        $this->assertNotFalse($this->_products()->save($copy));

        $this->assertSame(['a.jpg', 'b.jpg'], $this->_db->fetchFirstColumn('SELECT file FROM pictures WHERE product_id = 2 ORDER BY file'));
        $this->assertSame(2, $this->_count('SELECT COUNT(*) FROM pictures WHERE product_id = 1'));
        $this->assertSame(7, $this->_count('SELECT weight FROM specs WHERE product_id = 2'));
        $this->assertSame(1, $this->_count('SELECT COUNT(*) FROM specs WHERE product_id = 1'));
        $this->assertSame(['1', '2'], array_map('strval', $this->_db->fetchFirstColumn('SELECT tag_id FROM product_tags WHERE product_id = 2 ORDER BY tag_id')));
        $this->assertSame(2, $this->_count('SELECT COUNT(*) FROM product_tags WHERE product_id = 1'));
        $this->assertSame(2, $this->_count('SELECT COUNT(*) FROM tags'));
        $this->assertSame(1, $this->_count('SELECT COUNT(*) FROM categories'));

        // The original's records keep their ids
        $this->assertSame([1, 2], array_map(fn ($p) => (int)$p->id, $this->_list($original->pictures)));
    }

/**
 * A belongsToMany with its own join data (`through`): the copy gets new link rows
 * with the same data, the original links stay.
 *
 * @return void
 */
    public function testLinksThroughAJoinTableKeepTheirData(): void {
        foreach ([
            'CREATE TABLE labels (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50))',
            'CREATE TABLE product_labels (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER NOT NULL, label_id INTEGER NOT NULL, position INTEGER)',
            'CREATE UNIQUE INDEX product_labels_link ON product_labels (product_id, label_id)',
            "INSERT INTO labels (name) VALUES ('new'), ('sale')",
            'INSERT INTO product_labels (product_id, label_id, position) VALUES (1, 1, 5), (1, 2, 9)',
        ] as $sql) {
            $this->_db->executeStatement($sql);
        }
        $this->_products()->belongsToMany('Labels', ['through' => 'ProductLabels']);

        $original = $this->_products()->get(1, ['contain' => ['Labels']]);
        $copy = $original->duplicate(['associations' => ['Labels']]);
        $copy->set('code', 'C2');
        $this->assertNotFalse($this->_products()->save($copy));

        $this->assertSame(
            [['label_id' => 1, 'position' => 5], ['label_id' => 2, 'position' => 9]],
            array_map(fn ($r) => array_map('intval', $r), $this->_db->fetchAllAssociative('SELECT label_id, position FROM product_labels WHERE product_id = 2 ORDER BY label_id'))
        );
        $this->assertSame(2, $this->_count('SELECT COUNT(*) FROM product_labels WHERE product_id = 1'));
        $this->assertSame(2, $this->_count('SELECT COUNT(*) FROM labels'));
    }

/**
 * Dots reach the associations of an association, by name or with '*'.
 *
 * @return void
 */
    public function testNestedAssociations(): void {
        foreach (['Pictures.Notes', 'Pictures.*'] as $i => $path) {
            $original = $this->_products()->get(1, ['contain' => ['Pictures' => ['Notes']]]);
            $copy = $original->duplicate(['associations' => [$path]]);
            $this->assertSame(['Pictures', 'Pictures.Notes'], $copy->duplicatedAssociations(), $path);
            $copy->set('code', 'N' . $i);
            $this->assertNotFalse($this->_products()->save($copy), $path);

            $id = (int)$copy->get('id');
            $this->assertSame(1, $this->_count("SELECT COUNT(*) FROM notes n JOIN pictures p ON p.id = n.picture_id WHERE p.product_id = $id"), $path);
        }
        $this->assertSame(1, $this->_count('SELECT COUNT(*) FROM notes WHERE picture_id = 1'));
    }

/**
 * '*' copies the loaded associations and skips the others.
 *
 * @return void
 */
    public function testStarCopiesTheLoadedOnes(): void {
        $original = $this->_products()->get(1, ['contain' => ['Pictures']]);
        $copy = $original->duplicate(['associations' => ['*']]);
        $copy->set('code', 'C2');
        $this->_products()->save($copy);

        $this->assertSame(2, $this->_count('SELECT COUNT(*) FROM pictures WHERE product_id = 2'));
        $this->assertSame(0, $this->_count('SELECT COUNT(*) FROM product_tags WHERE product_id = 2'));
        $this->assertSame(0, $this->_count('SELECT COUNT(*) FROM specs WHERE product_id = 2'));
    }

/**
 * A named association that is not loaded, an unknown name, a name below a belongsTo
 * or belongsToMany, an entity without table and a bad option all throw.
 *
 * @return void
 */
    public function testWrongAssociationsThrow(): void {
        $product = $this->_products()->get(1, ['contain' => ['Categories', 'Tags']]);
        $cases = [
            'not loaded' => [$product, ['Pictures'], 'not loaded'],
            'unknown' => [$product, ['Picture'], 'not an association'],
            'below belongsTo' => [$product, ['Categories.Products'], 'belongsTo'],
            'below belongsToMany' => [$product, ['Tags.Products'], 'belongsToMany'],
            'star in the middle' => [$product, ['*.Notes'], 'only at the end'],
            'no table' => [new Entity(['name' => 'x']), ['*'], 'no table'],
            'bad option' => [$product, true, 'false or a list'],
        ];
        foreach ($cases as $case => [$entity, $associations, $message]) {
            try {
                $entity->duplicate(['associations' => $associations]);
                $this->fail("$case: expected an exception");
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($message, $exception->getMessage(), $case);
            }
        }

        // A belongsTo below '*' is fine: it has nothing to copy
        $this->assertInstanceOf(Entity::class, $product->duplicate(['associations' => ['*', 'Categories.*']]));
    }

/**
 * An entity without table is copied without 'id'.
 *
 * @return void
 */
    public function testAnEntityWithoutTable(): void {
        $copy = (new Entity(['id' => 3, 'name' => 'x'], ['markNew' => false]))->duplicate();

        $this->assertNull($copy->get('id'));
        $this->assertSame('x', $copy->get('name'));
        $this->assertTrue($copy->isNew());
    }

    private function _list($records): array {
        return is_array($records) ? $records : iterator_to_array($records);
    }

}
