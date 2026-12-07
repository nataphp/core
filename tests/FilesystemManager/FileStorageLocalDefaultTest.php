<?php
/**
 * NATAPHP – FileStorage::store('local') without configuration read
 * $config['adapter'] from null (a warning, then "Adapter not supported"), and
 * the default store without `defaultStore` was null from a string function.
 */

namespace Nata\Test\FilesystemManager;

use Nata\Core\Configure;
use Nata\FilesystemManager\Exception\FileStorageException;
use Nata\FilesystemManager\FileStorage;
use Nata\FilesystemManager\FileStorage\Adapter\Local;
use PHPUnit\Framework\TestCase;

class FileStorageLocalDefaultTest extends TestCase {

    private mixed $_storage;

    private array $_stores = [];

    private mixed $_config;

    protected function setUp(): void {
        $this->_storage = Configure::read('Filesystem.storage');
        $this->_stores = (array)$this->_property('_stores')->getValue();
        $this->_config = $this->_property('_config')->getValue();
        $this->_reset();
    }

    protected function tearDown(): void {
        Configure::write('Filesystem.storage', $this->_storage);
        $this->_property('_stores')->setValue(null, $this->_stores);
        $this->_property('_config')->setValue(null, $this->_config);
    }

    private function _property(string $name): \ReflectionProperty {
        return new \ReflectionProperty(FileStorage::class, $name);
    }

    /**
     * No store loaded and the configuration read again.
     */
    private function _reset(): void {
        $this->_property('_stores')->setValue(null, []);
        $this->_property('_config')->setValue(null, null);
    }

    public function testLocalWorksWithoutConfiguration(): void {
        Configure::delete('Filesystem.storage');

        $store = FileStorage::store('local');

        $this->assertInstanceOf(Local::class, $store);
        $this->assertSame('local', $store->getStoreName());
        $this->assertSame('public', $store->config('root'));
    }

    public function testLocalTakesItsSettingsWithoutAnAdapter(): void {
        Configure::write('Filesystem.storage', ['stores' => ['local' => ['root' => 'tmp/files']]]);

        $store = FileStorage::store('local');

        $this->assertInstanceOf(Local::class, $store);
        $this->assertSame('tmp/files', $store->config('root'));
    }

    public function testTheDefaultStoreIsLocalWithoutTheSetting(): void {
        Configure::delete('Filesystem.storage');

        $this->assertSame('local', FileStorage::getStoreName(FileStorage::DEFAULT_STORE));
        $this->assertInstanceOf(Local::class, FileStorage::store(FileStorage::DEFAULT_STORE));
    }

    public function testTheDefaultStoreSettingStillCounts(): void {
        Configure::write('Filesystem.storage', ['defaultStore' => 'files']);

        $this->assertSame('files', FileStorage::getStoreName(FileStorage::DEFAULT_STORE));
    }

    public function testAnotherStoreWithoutConfigurationIsRefused(): void {
        Configure::delete('Filesystem.storage');

        $this->expectExceptionMessage('Store "files" is not set.');
        FileStorage::store('files');
    }

    public function testAStoreWithoutAdapterIsRefused(): void {
        Configure::write('Filesystem.storage', ['stores' => ['files' => ['root' => 'x']]]);

        $this->expectException(FileStorageException::class);
        $this->expectExceptionMessage('Store "files" has no adapter.');
        FileStorage::store('files');
    }

}
