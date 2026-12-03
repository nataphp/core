<?php
/**
 * NATAPHP – Local file storage adapter: info() and read().
 */

namespace Nata\Test\FilesystemManager;

use Nata\FilesystemManager\FileStorage\Adapter\Local;
use PHPUnit\Framework\TestCase;

/**
 * The Local adapter answers info() and read() like the object storage
 * adapters, so code that uses them runs against a local store in tests.
 */
class LocalAdapterTest extends TestCase {

/**
 * Root of the store.
 *
 * @var string
 */
    private string $_root;

/**
 * Temporary root.
 *
 * @return void
 */
    protected function setUp(): void {
        $this->_root = str_replace('\\', '/', TMP . 'local-adapter-' . bin2hex(random_bytes(4)));
    }

/**
 * Remove the temporary root.
 *
 * @return void
 */
    protected function tearDown(): void {
        if (is_dir($this->_root)) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->_root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($files as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
            rmdir($this->_root);
        }
    }

/**
 * info() gives the size and the SHA-256 of a stored file, read() its
 * contents; both null for a missing file.
 *
 * @return void
 */
    public function testInfoAndRead(): void {
        $adapter = new Local('test', ['root' => $this->_root]);
        $adapter->put('a/b.txt', 'hello');

        $info = $adapter->info('a/b.txt');
        $this->assertSame(5, $info['size']);
        $this->assertSame(hash('sha256', 'hello'), $info['checksumSha256']);
        $this->assertNull($info['etag']);
        $this->assertSame('hello', $adapter->read('a/b.txt'));

        $this->assertNull($adapter->info('a/missing.txt'));
        $this->assertNull($adapter->read('a/missing.txt'));
    }

/**
 * A key never leaves the store: `..` and full paths outside the root are
 * refused (put('../../x') wrote outside it, read() took any full path).
 * A full path inside the root still works, as put() returns it.
 *
 * @return void
 */
    public function testPathsStayInsideTheStore(): void {
        $adapter = new Local('test', ['root' => $this->_root . '/store']);
        $outside = $this->_root . '/outside.txt';
        mkdir($this->_root, 0777, true);
        file_put_contents($outside, 'secret');

        $this->assertNull($adapter->put('../outside-written.txt', 'x'));
        $this->assertNull($adapter->put('a/../../outside-written.txt', 'x'));
        $this->assertFileDoesNotExist($this->_root . '/outside-written.txt');

        foreach (['../outside.txt', 'a/../../outside.txt', $outside, "a\0.txt"] as $path) {
            $this->assertNull($adapter->read($path), $path);
            $this->assertNull($adapter->info($path), $path);
            $this->assertNull($adapter->get($path), $path);
            $this->assertFalse($adapter->exists($path), $path);
        }

        $fullPath = $adapter->put('a/d.txt', 'inside');
        $this->assertNotNull($fullPath);
        $this->assertStringStartsWith($this->_root . '/store/', $fullPath);
        $this->assertSame('inside', $adapter->read($fullPath));
        $this->assertSame('inside', $adapter->read('a/d.txt'));
    }

}
