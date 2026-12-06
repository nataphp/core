<?php
/**
 * NATAPHP-12, 13, 14 – ORM bugs found in the apps:
 * - the association option 'order' was ignored (only 'sort' worked);
 * - contain() with a nested array loaded nothing under it, without an error;
 * - a beforeSave that returned false did not stop the save.
 * NATAPHP-23 – JSON columns: updateAll() passed arrays as they were, and
 * find() can now decode them (decodeJson(), off by default).
 */

namespace Nata\Test\ORM;

use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

class AppReportedBugsTest extends TestCase {

    private static int $_count = 0;

    private \Doctrine\DBAL\Connection $_db;

    protected function setUp(): void {
        TableRegistry::clear();
        $name = 'app_reported_bugs_' . (++self::$_count);
        ConnectionManager::config($name, ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => $name]);
        Configure::write('Database.config', $name);
        $this->_db = ConnectionManager::get($name)->getDoctrineConnection();
        // MySQL has a JSON type; SQLite needs to be told that "json" is one
        $this->_db->getDatabasePlatform()->registerDoctrineTypeMapping('json', 'json');

        $this->_db->executeStatement('CREATE TABLE menus (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(50))');
        $this->_db->executeStatement('CREATE TABLE dishes (id INTEGER PRIMARY KEY AUTOINCREMENT, menu_id INTEGER, name VARCHAR(50), position INTEGER)');
        $this->_db->executeStatement('CREATE TABLE dish_portions (id INTEGER PRIMARY KEY AUTOINCREMENT, dish_id INTEGER, size VARCHAR(10))');
        $this->_db->executeStatement('CREATE TABLE settings (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(20), options JSON NULL)');
        $this->_db->executeStatement("INSERT INTO settings (name, options) VALUES ('a', '{\"x\":1}')");
        $this->_db->executeStatement("INSERT INTO menus (name) VALUES ('lunch')");
        $this->_db->executeStatement("INSERT INTO dishes (menu_id, name, position) VALUES (1, 'soup', 2), (1, 'fish', 3), (1, 'bread', 1)");
        $this->_db->executeStatement("INSERT INTO dish_portions (dish_id, size) VALUES (1, 'small'), (1, 'large'), (2, 'half')");
    }

    private function _menus(array $dishesOptions = []) {
        $dishes = TableRegistry::get('Dishes');
        $dishes->hasMany('DishPortions');
        $menus = TableRegistry::get('Menus');
        $menus->hasMany('Dishes', $dishesOptions);

        return $menus;
    }

    private static function _rows($value): array {
        $rows = [];
        foreach ($value ?? [] as $row) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function testOrderSortsTheAssociation(): void {
        $menu = $this->_menus(['order' => ['Dishes.position' => 'ASC']])->find()->contain('Dishes')->first();

        $this->assertSame(['bread', 'soup', 'fish'], array_map(fn ($dish) => $dish->name, self::_rows($menu->dishes)));
    }

    public function testOrderDescending(): void {
        $menu = $this->_menus(['order' => ['Dishes.position' => 'DESC']])->find()->contain('Dishes')->first();

        $this->assertSame(['fish', 'soup', 'bread'], array_map(fn ($dish) => $dish->name, self::_rows($menu->dishes)));
    }

    public function testNestedContainLoadsTheInnerAssociation(): void {
        $menus = $this->_menus(['sort' => ['Dishes.position' => 'ASC']]);
        $nested = $menus->find()->contain(['Dishes' => ['DishPortions']])->first();
        TableRegistry::clear();
        $dotted = $this->_menus(['sort' => ['Dishes.position' => 'ASC']])->find()->contain(['Dishes', 'Dishes.DishPortions'])->first();

        $sizes = fn ($menu) => array_map(fn ($dish) => array_map(fn ($portion) => $portion->size, self::_rows($dish->dish_portions)), self::_rows($menu->dishes));
        $this->assertSame([[], ['small', 'large'], ['half']], $sizes($dotted));
        $this->assertSame($sizes($dotted), $sizes($nested));
    }

    public function testNestedContainWithOptionsAndKeys(): void {
        $menus = $this->_menus(['sort' => ['Dishes.position' => 'ASC']]);
        $menu = $menus->find()->contain(['Dishes' => ['DishPortions' => ['builder' => fn ($query) => $query->where(['DishPortions.size' => 'large'])]]])->first();

        $sizes = array_map(fn ($dish) => array_map(fn ($portion) => $portion->size, self::_rows($dish->dish_portions)), self::_rows($menu->dishes));
        $this->assertSame([[], ['large'], []], $sizes);
    }

    public function testBeforeSaveReturningFalseCancelsTheSave(): void {
        $dishes = TableRegistry::get('Dishes');
        $dishes->eventManager()->on('Model.beforeSave', function ($event) {
            return $event->data('entity')->name !== 'forbidden';
        });

        $this->assertFalse($dishes->save($dishes->newEntity(['menu_id' => 1, 'name' => 'forbidden', 'position' => 9])));
        $this->assertSame(0, (int)$this->_db->fetchOne("SELECT COUNT(*) FROM dishes WHERE name = 'forbidden'"));

        $this->assertNotFalse($dishes->save($dishes->newEntity(['menu_id' => 1, 'name' => 'allowed', 'position' => 9])));
        $this->assertSame(1, (int)$this->_db->fetchOne("SELECT COUNT(*) FROM dishes WHERE name = 'allowed'"));
    }

    public function testBeforeSaveStoppingTheEventCancelsTheSave(): void {
        $dishes = TableRegistry::get('Dishes');
        $dishes->eventManager()->on('Model.beforeSave', function ($event) {
            $event->stopPropagation();
        });

        $this->assertFalse($dishes->save($dishes->newEntity(['menu_id' => 1, 'name' => 'stopped', 'position' => 9])));
        $this->assertSame(0, (int)$this->_db->fetchOne("SELECT COUNT(*) FROM dishes WHERE name = 'stopped'"));
    }

    public function testUpdateAllEncodesArraysInJsonColumns(): void {
        // SQLite has no "UPDATE settings Settings": a table that writes it without the alias
        require_once __DIR__ . '/AssociationFixesTest.php';
        $settings = TableRegistry::get('Settings', ['className' => SqliteNoAliasTable::class]);

        $settings->updateAll(['options' => ['y' => [1, 2]]], ['name' => 'a']);
        $this->assertSame('{"y":[1,2]}', $this->_db->fetchOne("SELECT options FROM settings WHERE name = 'a'"));

        // A string is left alone: it may already be JSON
        $settings->updateAll(['options' => '{"z":3}'], ['name' => 'a']);
        $this->assertSame('{"z":3}', $this->_db->fetchOne("SELECT options FROM settings WHERE name = 'a'"));
    }

    public function testJsonColumnsAreDecodedOnlyWhenAsked(): void {
        $settings = TableRegistry::get('Settings');
        $this->assertSame('{"x":1}', $settings->find()->first()->options, 'strings by default, as before');

        $settings->decodeJson(true);
        $this->assertSame(['x' => 1], $settings->find()->first()->options);
        $this->assertSame('a', $settings->find()->first()->name);
    }

    // NATAPHP-24: count() of a result set
    public function testCountOfAResultSet(): void {
        $this->_menus();
        $this->assertSame(3, count(TableRegistry::get('Dishes')->find()->all()));
    }

}
