<?php
/**
 * NATAPHP – ORM: the conditions of where(), as an application writes them.
 */

namespace Nata\Test\ORM;

use Nata\Database\Query\QueryExpression;
use Nata\ORM\TableRegistry;

class QueryConditionsTest extends OrmTestCase {

    protected function schema(): array {
        return [
            'CREATE TABLE products (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50), price INTEGER, category VARCHAR(20) NULL)',
            "INSERT INTO products (name, price, category) VALUES ('apple', 10, 'fruit'), ('banana', 20, 'fruit'), ('carrot', 30, 'veg'), ('dates', 40, NULL)",
        ];
    }

    private function names(array $conditions): array {
        $query = TableRegistry::get('Products')->find()->where($conditions)->order('Products.id');
        return $this->column($query, 'name');
    }

    public function testEquality(): void {
        $this->assertSame(['banana'], $this->names(['name' => 'banana']));
        $this->assertSame(['banana'], $this->names(['Products.name' => 'banana']));
        $this->assertSame(['banana'], $this->names(['name =' => 'banana']));
    }

    public function testComparisonOperators(): void {
        $this->assertSame(['carrot', 'dates'], $this->names(['price >' => 20]));
        $this->assertSame(['banana', 'carrot', 'dates'], $this->names(['price >=' => 20]));
        $this->assertSame(['apple'], $this->names(['price <' => 20]));
        $this->assertSame(['apple', 'banana'], $this->names(['price <=' => 20]));
        $this->assertSame(['apple', 'carrot', 'dates'], $this->names(['price !=' => 20]));
        $this->assertSame(['apple', 'carrot', 'dates'], $this->names(['price <>' => 20]));
    }

    public function testAListIsIn(): void {
        $this->assertSame(['apple', 'carrot'], $this->names(['name' => ['apple', 'carrot']]));
        $this->assertSame(['apple', 'carrot'], $this->names(['name IN' => ['apple', 'carrot']]));
        $this->assertSame(['banana', 'dates'], $this->names(['name NOT IN' => ['apple', 'carrot']]));
    }

    public function testAnEmptyListMatchesNothingAndNotInAnEmptyListEverything(): void {
        $this->assertSame([], $this->names(['name IN' => []]));
        $this->assertSame([], $this->names(['name' => []]));
        $this->assertCount(4, $this->names(['name NOT IN' => []]));
    }

    public function testNull(): void {
        $this->assertSame(['dates'], $this->names(['category' => null]));
        $this->assertSame(['dates'], $this->names(['category IS' => null]));
        $this->assertSame(['apple', 'banana', 'carrot'], $this->names(['category IS NOT' => null]));
        $this->assertSame(['apple', 'banana', 'carrot'], $this->names(['category !=' => null]));
    }

    public function testIsAndIsNotWithAValue(): void {
        // = and <>: one condition for a value that may be null ('parent_id IS' => $parentId)
        $this->assertSame(['carrot'], $this->names(['category IS' => 'veg']));
        $this->assertSame(['apple', 'banana'], $this->names(['category IS NOT' => 'veg']));
        $this->assertSame(['carrot'], $this->names(['category is' => 'veg']));
    }

    public function testLike(): void {
        $this->assertSame(['banana', 'carrot', 'dates'], $this->names(['name LIKE' => '%a%', 'name !=' => 'apple']));
        $this->assertSame(['apple', 'banana', 'dates'], $this->names(['name NOT LIKE' => 'c%']));
    }

    public function testBetween(): void {
        $this->assertSame(['banana', 'carrot'], $this->names(['price BETWEEN' => [20, 30]]));
        $this->assertSame(['apple', 'dates'], $this->names(['price NOT BETWEEN' => [20, 30]]));
    }

    public function testOperatorsAreCaseInsensitive(): void {
        // A lower-case operator was read as "=": 'name like' => '%a%' looked for
        // the name "%a%" and found nothing, with no error.
        $this->assertSame(['carrot'], $this->names(['name like' => 'c%']));
        $this->assertSame(['apple', 'carrot'], $this->names(['name in' => ['apple', 'carrot']]));
        $this->assertSame(['banana', 'dates'], $this->names(['name not in' => ['apple', 'carrot']]));
        $this->assertSame(['dates'], $this->names(['category is' => null]));
    }

    public function testConditionsOfOneArrayAreJoinedByAnd(): void {
        $this->assertSame(['banana'], $this->names(['category' => 'fruit', 'price >' => 10]));
    }

    public function testOrAndGroups(): void {
        $this->assertSame(['apple', 'dates'], $this->names(['OR' => ['name' => 'apple', 'category IS' => null]]));

        // A group without a key is one condition of the OR, its own conditions joined by AND
        $this->assertSame(['banana', 'carrot'], $this->names(['OR' => [
            ['category' => 'fruit', 'price >' => 10],
            ['category' => 'veg'],
        ]]));

        $this->assertSame(['banana'], $this->names(['category' => 'fruit', 'OR' => ['price' => 20, 'name' => 'none']]));
    }

    public function testNot(): void {
        // As in SQL, NOT of a comparison with NULL is not true: "dates" has no category
        $this->assertSame(['carrot'], $this->names(['NOT' => ['category' => 'fruit']]));
        $this->assertSame(['apple', 'carrot', 'dates'], $this->names(['NOT' => ['category' => 'fruit', 'price' => 20]]));
        $this->assertSame(['apple'], $this->names(['NOT' => ['OR' => ['price >' => 15, 'name' => 'none']]]));
    }

    public function testAnUnknownOperatorIsRefused(): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->names(['price + 1 >' => 3]);
    }

    public function testARawStringCondition(): void {
        $this->assertSame(['carrot', 'dates'], $this->names(['price > 25']));
    }

    public function testAClosureGetsAnExpression(): void {
        $query = TableRegistry::get('Products')->find()
            ->where(fn(QueryExpression $exp) => $exp->gt('price', 10)->lt('price', 40))
            ->order('Products.id');
        $this->assertSame(['banana', 'carrot'], $this->column($query, 'name'));

        $query = TableRegistry::get('Products')->find()
            ->where(['OR' => fn(QueryExpression $exp) => $exp->eq('name', 'apple')->isNull('category')])
            ->order('Products.id');
        $this->assertSame(['apple', 'dates'], $this->column($query, 'name'));
    }

    public function testWhereAddsAndClearWhereStartsOver(): void {
        $query = TableRegistry::get('Products')->find()->where(['category' => 'fruit'])->where(['price' => 20]);
        $this->assertSame(['banana'], $this->column($query, 'name'));

        $query = TableRegistry::get('Products')->find()->where(['category' => 'fruit'])->clearWhere()->where(['price' => 30]);
        $this->assertSame(['carrot'], $this->column($query, 'name'));
    }

    public function testOrWhereIsEverythingSoFarOrTheNewConditions(): void {
        $query = TableRegistry::get('Products')->find()
            ->where(['category' => 'fruit'])
            ->where(['price' => 20])
            ->orWhere(['name' => 'dates'])
            ->order('Products.id');
        $this->assertSame(['banana', 'dates'], $this->column($query, 'name'));
    }

    public function testValuesAreBoundNotWrittenIntoTheSql(): void {
        $this->assertSame([], $this->names(['name' => "x' OR '1'='1"]));
        $this->assertSame([], $this->names(['name IN' => ["x') OR ('1'='1"]]));
    }
}
