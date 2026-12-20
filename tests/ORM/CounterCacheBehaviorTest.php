<?php
/**
 * NATAPHP – ORM: the CounterCache behavior.
 */

namespace Nata\Test\ORM;

use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

class CounterCacheBehaviorTest extends OrmTestCase {

    protected function schema(): array {
        return [
            'CREATE TABLE customers (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50), order_count INTEGER NOT NULL DEFAULT 0, paid_count INTEGER NOT NULL DEFAULT 0)',
            'CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_id INTEGER NULL, paid INTEGER NOT NULL DEFAULT 0)',
            "INSERT INTO customers (name) VALUES ('Ana'), ('Bruno')",
        ];
    }

    private function orders(): Table {
        $orders = TableRegistry::get('Orders');
        $orders->belongsTo('Customers');
        $orders->addBehavior('CounterCache', ['Customers' => [
            'order_count',
            'paid_count' => ['conditions' => ['Orders.paid' => 1]],
        ]]);
        return $orders;
    }

    private function counts(): array {
        return $this->db->fetchAllKeyValue('SELECT name, order_count || \'/\' || paid_count FROM customers ORDER BY id');
    }

    public function testAnInsertCounts(): void {
        $orders = $this->orders();
        $orders->save(['customer_id' => 1]);
        $orders->save(['customer_id' => 1, 'paid' => 1]);
        $this->assertSame(['Ana' => '2/1', 'Bruno' => '0/0'], $this->counts());
    }

    public function testADeleteCounts(): void {
        $orders = $this->orders();
        $order = $orders->save(['customer_id' => 1, 'paid' => 1]);
        $orders->save(['customer_id' => 1]);
        $orders->delete($order);
        $this->assertSame(['Ana' => '1/0', 'Bruno' => '0/0'], $this->counts());
    }

    public function testMovingARowCountsBothParents(): void {
        $orders = $this->orders();
        $order = $orders->save(['customer_id' => 1, 'paid' => 1]);
        $orders->save($order->set('customer_id', 2));
        $this->assertSame(['Ana' => '0/0', 'Bruno' => '1/1'], $this->counts());
    }

    public function testAChangeOfTheScopeCounts(): void {
        $orders = $this->orders();
        $order = $orders->save(['customer_id' => 1]);
        $orders->save($order->set('paid', 1));
        $this->assertSame(['Ana' => '1/1', 'Bruno' => '0/0'], $this->counts());
    }

    public function testIgnoreCounterCache(): void {
        $this->orders()->save(['customer_id' => 1], ['ignoreCounterCache' => true]);
        $this->assertSame(['Ana' => '0/0', 'Bruno' => '0/0'], $this->counts());
    }

    public function testARowWithoutParentCountsNothing(): void {
        $this->orders()->save(['customer_id' => null]);
        $this->assertSame(['Ana' => '0/0', 'Bruno' => '0/0'], $this->counts());
    }
}
