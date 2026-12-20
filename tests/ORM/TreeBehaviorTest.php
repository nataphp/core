<?php
/**
 * NATAPHP – ORM: the Tree behavior (nested set: insert, finders, move, delete).
 */

namespace Nata\Test\ORM;

use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

class TreeBehaviorTest extends OrmTestCase {

    private ?Table $_categories = null;

    protected function schema(): array {
        return [
            'CREATE TABLE categories (id INTEGER PRIMARY KEY AUTOINCREMENT, parent_id INTEGER NULL, name VARCHAR(50), lft INTEGER NULL, rght INTEGER NULL)',
        ];
    }

    private function categories(): Table {
        if ($this->_categories === null) {
            $this->_categories = TableRegistry::get('Categories');
            $this->_categories->addBehavior('Tree');
        }
        return $this->_categories;
    }

    /**
     * Food > (Fruit > (Apple, Pear), Veg); Drinks.
     *
     * @return array<string, int> Ids by name.
     */
    private function build(): array {
        $ids = [];
        foreach ([['Food', null], ['Fruit', 'Food'], ['Apple', 'Fruit'], ['Pear', 'Fruit'], ['Veg', 'Food'], ['Drinks', null]] as [$name, $parent]) {
            $node = $this->categories()->save(['name' => $name, 'parent_id' => $parent ? $ids[$parent] : null]);
            $ids[$name] = (int)$node->id;
        }
        return $ids;
    }

    private function sets(): array {
        return array_map(fn($row) => $row['name'] . ':' . $row['lft'] . '-' . $row['rght'], $this->db->fetchAllAssociative('SELECT name, lft, rght FROM categories ORDER BY lft'));
    }

    public function testInsertingKeepsTheNestedSet(): void {
        $this->build();
        $this->assertSame(['Food:1-10', 'Fruit:2-7', 'Apple:3-4', 'Pear:5-6', 'Veg:8-9', 'Drinks:11-12'], $this->sets());
    }

    public function testFindChildren(): void {
        $ids = $this->build();
        $this->assertSame(['Fruit', 'Apple', 'Pear', 'Veg'], $this->column($this->categories()->find('children', ['for' => $ids['Food']]), 'name'));
        $this->assertSame(['Fruit', 'Veg'], $this->column($this->categories()->find('children', ['for' => $ids['Food'], 'direct' => true]), 'name'));
    }

    public function testFindPath(): void {
        $ids = $this->build();
        $this->assertSame(['Food', 'Fruit', 'Pear'], $this->column($this->categories()->find('path', ['for' => $ids['Pear']]), 'name'));
    }

    public function testFindTreeList(): void {
        $this->build();
        $list = $this->categories()->find('treeList', ['valueField' => 'name'])->toArray();
        $this->assertSame(['Food', '_Fruit', '__Apple', '__Pear', '_Veg', 'Drinks'], array_values($list));
    }

    public function testFindTree(): void {
        $this->build();
        $tree = $this->categories()->find('tree')->toArray();
        $this->assertSame(['Food', 'Drinks'], $this->column($tree, 'name'));
        $this->assertSame(['Fruit', 'Veg'], $this->column($tree[0]->children, 'name'));
    }

    public function testCountsAndLevels(): void {
        $ids = $this->build();
        $food = $this->categories()->get($ids['Food']);
        $this->assertSame(4, $this->categories()->childCount($food));
        $this->assertSame(2, $this->categories()->childCount($food, true));
        $this->assertTrue($this->categories()->hasChildren($food));
        $this->assertSame(2, $this->categories()->getLevel($ids['Apple']));
    }

    public function testMovingANodeToAnotherParent(): void {
        $ids = $this->build();
        $this->categories()->save($this->categories()->get($ids['Fruit'])->set('parent_id', $ids['Drinks']));
        $this->assertSame(['Food:1-4', 'Veg:2-3', 'Drinks:5-12', 'Fruit:6-11', 'Apple:7-8', 'Pear:9-10'], $this->sets());
    }

    public function testMoveUpAndDown(): void {
        $ids = $this->build();
        $this->categories()->moveUp($this->categories()->get($ids['Pear']));
        $this->assertSame(['Pear', 'Apple'], $this->column($this->categories()->find('children', ['for' => $ids['Fruit']]), 'name'));
        $this->categories()->moveDown($this->categories()->get($ids['Pear']));
        $this->assertSame(['Apple', 'Pear'], $this->column($this->categories()->find('children', ['for' => $ids['Fruit']]), 'name'));
    }

    public function testDeletingANodeDeletesItsSubtree(): void {
        $ids = $this->build();
        $this->categories()->delete($this->categories()->get($ids['Fruit']));
        $this->assertSame(['Food:1-4', 'Veg:2-3', 'Drinks:5-6'], $this->sets());
    }

    public function testRecover(): void {
        $this->build();
        $this->db->executeStatement('UPDATE categories SET lft = NULL, rght = NULL');
        $this->categories()->recover();
        $this->assertSame(['Food:1-10', 'Fruit:2-7', 'Apple:3-4', 'Pear:5-6', 'Veg:8-9', 'Drinks:11-12'], $this->sets());
    }
}
