<?php
/**
 * NATAPHP – Cache::set() temporary settings are reset after the next write;
 * File::clear() with groups.
 */

namespace Nata\Test\Cache;

use Nata\Cache\Cache;
use PHPUnit\Framework\TestCase;

class CacheFixesTest extends TestCase {

    private string $_name;

    private string $_path;

    protected function setUp(): void {
        $this->_name = 'fixes_' . bin2hex(random_bytes(4));
        $this->_path = TMP . 'cache' . DS . $this->_name . DS;
        mkdir($this->_path, 0777, true);
    }

    protected function tearDown(): void {
        Cache::drop($this->_name);
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->_path, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->_path);
    }

    private function configure(array $settings = []): void {
        Cache::config($this->_name, $settings + ['engine' => 'File', 'path' => $this->_path, 'duration' => 3600, 'prefix' => 'fx_', 'probability' => 0]);
        Cache::settings($this->_name);
    }

    // The write operations called set(null, $config), which set() read as
    // the settings of 'default': the temporary duration stayed for good
    public function testTemporarySettingsAreResetAfterTheNextWrite(): void {
        $this->configure();

        Cache::set(['duration' => 5], $this->_name);
        $this->assertSame(5, Cache::settings($this->_name)['duration']);

        Cache::write('a', 1, $this->_name);
        $this->assertSame(3600, Cache::settings($this->_name)['duration']); // v1.6.0: 5

        Cache::set('duration', 7, $this->_name);
        Cache::set(null, $this->_name);
        $this->assertSame(3600, Cache::settings($this->_name)['duration']); // v1.6.0: 7
    }

    // With groups the files are in a folder per group, which clear() did
    // not read: nothing was deleted
    public function testClearWithGroups(): void {
        $this->configure(['groups' => ['posts']]);

        Cache::write('a', 'x', $this->_name);
        $this->assertSame('x', Cache::read('a', $this->_name));

        $this->assertTrue(Cache::clear(false, $this->_name));
        $this->assertNull(Cache::read('a', $this->_name) ?: null); // v1.6.0: 'x'
    }

}
