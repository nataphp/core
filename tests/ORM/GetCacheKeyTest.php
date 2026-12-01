<?php
/**
 * NATAPHP-1 – Table::get() with a cache and no key builds the key from the connection name.
 */

namespace Nata\Test\ORM;

use Nata\Cache\Cache;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;

/**
 * get() read Connection::$config, which does not exist: a warning, and a key
 * without the connection name, shared by every connection with that table.
 */
class GetCacheKeyTest extends TestCase {

    public function testGetWithCacheEmitsNoWarning(): void {
        ConnectionManager::config('get_cache', ['driver' => 'pdo_sqlite', 'memory' => true, 'dbname' => 'get_cache']);
        Configure::write('Database.config', 'get_cache');
        $db = ConnectionManager::get('get_cache')->getDoctrineConnection();
        $db->executeStatement('CREATE TABLE artigos (id INTEGER PRIMARY KEY, titulo TEXT)');
        $db->executeStatement("INSERT INTO artigos (id, titulo) VALUES (1, 'Olá')");
        Cache::config('get_cache', ['engine' => ['File'], 'path' => TMP . 'cache' . DS, 'duration' => 60]);

        $warnings = [];
        set_error_handler(function ($number, $message) use (&$warnings) {
            $warnings[] = $message;
            return true;
        });
        try {
            $article = TableRegistry::get('Artigos')->get(1, ['cache' => 'get_cache']);
        } finally {
            restore_error_handler();
        }

        $this->assertSame('Olá', $article->titulo);
        $this->assertSame([], $warnings);
    }

}
