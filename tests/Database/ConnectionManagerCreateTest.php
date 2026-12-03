<?php
/**
 * NATAPHP – ConnectionManager::create() never returns a connection to another database.
 */

namespace Nata\Test\Database;

use Nata\Database\ConnectionManager;
use PHPUnit\Framework\TestCase;

/**
 * create() named a runtime connection rand(10, 100): two configurations with the
 * same number shared the connection opened first. And config() changed the
 * settings of a name without dropping the connection already opened for it.
 */
class ConnectionManagerCreateTest extends TestCase {

    public function testEachSettingsGetTheirOwnConnection(): void {
        for ($i = 0; $i < 100; $i++) {
            $connection = ConnectionManager::create(['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => 'create_' . $i]);

            $this->assertSame('create_' . $i, $connection->getDoctrineConnection()->getParams()['dbname']);
        }
    }

    public function testSameSettingsShareTheConnection(): void {
        $settings = ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => 'create_same'];

        $this->assertSame(ConnectionManager::create($settings), ConnectionManager::create($settings));
    }

    public function testChangedSettingsOpenANewConnection(): void {
        ConnectionManager::config('create_changed', ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => 'first']);
        $first = ConnectionManager::get('create_changed');
        ConnectionManager::config('create_changed', ['driver' => 'pdo_sqlite', 'dbname' => 'second']);

        $second = ConnectionManager::get('create_changed');
        $this->assertNotSame($first, $second);
        $this->assertSame('second', $second->getDoctrineConnection()->getParams()['dbname']);

        ConnectionManager::config('create_changed', ['driver' => 'pdo_sqlite', 'dbname' => 'second']);
        $this->assertSame($second, ConnectionManager::get('create_changed'));
    }

}
