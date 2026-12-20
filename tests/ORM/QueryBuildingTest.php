<?php
/**
 * NATAPHP – ORM: select, order, pages, count(), first(), finders and get().
 */

namespace Nata\Test\ORM;

use Nata\ORM\Entity;
use RecordNotFoundException;
use Nata\ORM\Query;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

class ProductsTable extends Table {

    protected $_table = 'products';

    protected $_alias = 'Products';

    /**
     * Products of a category, from the option "category".
     *
     * @param \Nata\ORM\Query $query Query.
     * @param array $options Options.
     * @return \Nata\ORM\Query
     */
    public function findInCategory(Query $query, array $options): Query {
        return $query->where(['Products.category' => $options['category']]);
    }
}

class QueryBuildingTest extends OrmTestCase {

    protected function schema(): array {
        return [
            'CREATE TABLE products (id INTEGER PRIMARY KEY AUTOINCREMENT, parent_id INTEGER NULL, name VARCHAR(50), price INTEGER, category VARCHAR(20) NULL)',
            "INSERT INTO products (parent_id, name, price, category) VALUES (NULL, 'apple', 10, 'fruit'), (1, 'banana', 20, 'fruit'), (1, 'carrot', 30, 'veg'), (2, 'dates', 40, NULL), (NULL, 'eggs', 20, 'veg')",
        ];
    }

    private ?Table $_products = null;

    private function products(): Table {
        return $this->_products ??= TableRegistry::get('Products', ['className' => ProductsTable::class]);
    }

    public function testOrder(): void {
        $this->assertSame(['eggs', 'dates', 'carrot', 'banana', 'apple'], $this->column($this->products()->find()->order(['name' => 'DESC']), 'name'));
        $this->assertSame(['apple', 'banana', 'eggs', 'carrot', 'dates'], $this->column($this->products()->find()->order(['price' => 'ASC', 'id' => 'ASC']), 'name'));
        $this->assertSame(['dates', 'carrot', 'eggs', 'banana', 'apple'], $this->column($this->products()->find()->order(['price' => 'DESC', 'id' => 'DESC']), 'name'));
        $this->assertSame(['apple', 'banana', 'carrot', 'dates', 'eggs'], $this->column($this->products()->find()->order('Products.name'), 'name'));
    }

    public function testLimitOffsetAndPage(): void {
        $query = $this->products()->find()->order('Products.id');
        $this->assertSame(['apple', 'banana'], $this->column((clone $query)->limit(2), 'name'));
        $this->assertSame(['carrot', 'dates'], $this->column((clone $query)->limit(2)->offset(2), 'name'));
        $this->assertSame(['eggs'], $this->column((clone $query)->page(3, 2), 'name'));
    }

    public function testSelect(): void {
        $product = $this->products()->find()->select(['Products.id', 'Products.name'])->where(['id' => 2])->first();
        $this->assertSame('banana', $product->name);
        $this->assertFalse($product->has('price'));

        $product = $this->products()->find()->select(['SUM(Products.price) AS total'])->first();
        $this->assertEquals(120, $product->total);
    }

    public function testCountIgnoresLimitAndOrder(): void {
        $query = $this->products()->find()->where(['category' => 'fruit'])->order('Products.id')->limit(1);
        $this->assertSame(2, $query->count());
        $this->assertCount(1, $query->toArray());
    }

    public function testCountWithGroupCountsTheGroups(): void {
        $query = $this->products()->find()->select(['Products.category'])->groupBy('Products.category');
        $this->assertSame(3, $query->count());
    }

    public function testCountFollowsLaterConditions(): void {
        $query = $this->products()->find();
        $this->assertSame(5, $query->count());
        $query->where(['category' => 'veg']);
        $this->assertSame(2, $query->count());
    }

    public function testFirstAndFirstOrFail(): void {
        $this->assertSame('carrot', $this->products()->find()->where(['price >' => 20])->order('Products.id')->first()->name);
        $this->assertNull($this->products()->find()->where(['price >' => 100])->first());

        $this->expectException(RecordNotFoundException::class);
        $this->products()->find()->where(['price >' => 100])->firstOrFail();
    }

    public function testIsEmptyAndToArray(): void {
        $this->assertTrue($this->products()->find()->where(['name' => 'none'])->isEmpty());
        $this->assertFalse($this->products()->find()->isEmpty());

        $rows = $this->products()->find()->order('Products.id')->toArray();
        $this->assertCount(5, $rows);
        $this->assertInstanceOf(Entity::class, $rows[0]);
    }

    public function testWithoutHydrationRowsAreArrays(): void {
        $row = $this->products()->find()->where(['id' => 1])->hydrate(false)->first();
        $this->assertIsArray($row);
        $this->assertSame('apple', $row['name']);
    }

    public function testACustomFinderWithOptions(): void {
        $query = $this->products()->find('inCategory', ['category' => 'veg'])->order('Products.id');
        $this->assertSame(['carrot', 'eggs'], $this->column($query, 'name'));

        // a finder is a scope: where() adds to it
        $query = $this->products()->find('inCategory', ['category' => 'veg'])->where(['price' => 20]);
        $this->assertSame(['eggs'], $this->column($query, 'name'));
    }

    public function testAnUnknownFinderThrows(): void {
        $this->expectException(\BadMethodCallException::class);
        $this->products()->find('nothing');
    }

    public function testDynamicFinders(): void {
        $this->assertSame(['banana'], $this->column($this->products()->findByName('banana'), 'name'));
        $this->assertSame(['banana', 'eggs'], $this->column($this->products()->findByPrice(20)->order('Products.id'), 'name'));
        $this->assertSame(['eggs'], $this->column($this->products()->findByPriceAndCategory(20, 'veg'), 'name'));
        $this->assertSame(['apple', 'eggs'], $this->column($this->products()->findByNameOrCategory('apple', 'veg')->where(['price <' => 30])->order('Products.id'), 'name'));
    }

    public function testFindList(): void {
        $list = $this->products()->find('list', ['valueField' => 'name'])->where(['category' => 'fruit'])->toArray();
        $this->assertSame([1 => 'apple', 2 => 'banana'], $list);

        $list = $this->products()->find('list', ['keyField' => 'name', 'valueField' => 'price'])->where(['category' => 'veg'])->toArray();
        $this->assertEquals(['carrot' => 30, 'eggs' => 20], $list);

        $list = $this->products()->find('list', ['valueField' => 'name', 'groupField' => 'category'])->where(['category IS NOT' => null])->order('Products.id')->toArray();
        $this->assertSame(['fruit' => [1 => 'apple', 2 => 'banana'], 'veg' => [3 => 'carrot', 5 => 'eggs']], $list);
    }

    public function testFindThreaded(): void {
        $tree = $this->products()->find('threaded')->order('Products.id')->toArray();
        $this->assertSame(['apple', 'eggs'], $this->column($tree, 'name'));
        $this->assertSame(['banana', 'carrot'], $this->column($tree[0]->children, 'name'));
        $this->assertSame(['dates'], $this->column($tree[0]->children[0]->children, 'name'));
    }

    public function testFormatResults(): void {
        $query = $this->products()->find()->order('Products.id')->formatResults(function ($results) {
            return $results->map(function ($product) {
                $product->set('label', strtoupper($product->name));
                return $product;
            });
        });
        $this->assertSame(['APPLE', 'BANANA', 'CARROT', 'DATES', 'EGGS'], $this->column($query, 'label'));
    }

    public function testGet(): void {
        $this->assertSame('carrot', $this->products()->get(3)->name);

        $this->expectException(RecordNotFoundException::class);
        $this->products()->get(99);
    }

    public function testExists(): void {
        $this->assertTrue($this->products()->exists(['name' => 'eggs']));
        $this->assertFalse($this->products()->exists(['name' => 'figs']));
    }

    public function testDistinct(): void {
        $query = $this->products()->find()->select(['Products.price'])->distinct()->order('Products.price');
        $this->assertEquals([10, 20, 30, 40], $this->column($query, 'price'));
    }

    public function testAQueryRunsOnceAndIteratesAgain(): void {
        $query = $this->products()->find()->order('Products.id');
        $first = $this->column($query, 'name');
        $this->db->executeStatement("INSERT INTO products (name, price) VALUES ('figs', 50)");
        $this->assertSame($first, $this->column($query, 'name'));
    }
    public function testAStringUnderAnAliasIsAColumn(): void {
        $product = $this->products()->find()->select(['label' => 'Products.name', 'cost' => 'price'])->where(['id' => 2])->first();
        $this->assertSame('banana', $product->label);
        $this->assertEquals(20, $product->cost);
    }

    public function testAnExpressionUnderAnAliasIsRefused(): void {
        // it selected the text "SUM(Products.price)"; read as SQL it would let a value into the query
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SUM(Products.price) AS total');
        $this->products()->find()->select(['total' => 'SUM(Products.price)'])->first();
    }

    public function testRequestDataUnderAnAliasNeverReachesTheSql(): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->products()->find()->select(['name' => 'name FROM products; DROP TABLE products; --'])->first();
    }

    public function testTheAliasIsOnlyAName(): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->products()->find()->select(['x FROM products --' => 'Products.name'])->first();
    }

    public function testAnExpressionWithItsAliasOrAClosure(): void {
        $this->assertEquals(120, $this->products()->find()->select(['SUM(Products.price) AS total'])->first()->total);
        $this->assertEquals(120, $this->products()->find()->select(['total' => fn() => 'SUM(Products.price)'])->first()->total);
    }

    public function testANumberUnderAnAliasIsAValue(): void {
        $this->assertEquals(1, $this->products()->find()->select(['one' => 1])->first()->one);
    }
}
