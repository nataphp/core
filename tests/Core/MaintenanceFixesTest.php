<?php
/**
 * NATAPHP – Local::delete() and FileStorage::move(), the cron dispatcher's
 * arguments, ProcessManager::isRunning(), the Service daemon methods,
 * Configure::load().
 */

namespace Nata\Test\Core;

use Nata\Console\ProcessManager;
use Nata\Core\Configure;
use Nata\Core\Configure\Engine\PhpConfig;
use Nata\Cron\Dispatcher;
use Nata\FilesystemManager\FileStorage;
use Nata\FilesystemManager\FileStorage\Adapter\Local;
use Nata\Service\Service;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;

class MaintenanceFixesTest extends TestCase {

    private string $_root;

    protected function setUp(): void {
        $this->_root = str_replace('\\', '/', TMP . 'maintenance-' . bin2hex(random_bytes(4))) . '/';
        mkdir($this->_root, 0777, true);
    }

    protected function tearDown(): void {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->_root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->_root);
        Configure::delete('Filesystem.storage');
        foreach (['_config', '_stores'] as $property) {
            (new ReflectionProperty(FileStorage::class, $property))->setValue(null, null);
        }
    }

    // Local::delete() always returned false, so FileStorage::delete() did
    // nothing and move() only copied
    public function testLocalDeleteAndMove(): void {
        $adapter = new Local('test', ['root' => $this->_root . 'a']);
        $adapter->put('x/file.txt', "hello\n");

        $this->assertTrue($adapter->delete('x/file.txt')); // v1.6.0: false
        $this->assertFalse($adapter->exists('x/file.txt'));
        $this->assertFalse($adapter->delete('x/file.txt'), 'a missing file');
        $this->assertFalse($adapter->delete('../outside.txt'), 'outside the store');

        Configure::write('Filesystem.storage', ['defaultStore' => 'a', 'stores' => [
            'a' => ['adapter' => 'local', 'root' => $this->_root . 'a'],
            'b' => ['adapter' => 'local', 'root' => $this->_root . 'b'],
        ]]);
        foreach (['_config', '_stores'] as $property) {
            (new ReflectionProperty(FileStorage::class, $property))->setValue(null, null);
        }
        $adapter->put('x/move.txt', "hello\n");

        $this->assertNotFalse(FileStorage::move('x/move.txt', 'a', 'b'));
        $this->assertFileExists($this->_root . 'b/x/move.txt');
        $this->assertFileDoesNotExist($this->_root . 'a/x/move.txt'); // v1.6.0: still there
    }

    // dasherize() went over every argument: "2026-12-03" became "20261203";
    // and "send_emails" became "send.emails", a method that does not exist
    public function testCronArgumentsAreKept(): void {
        $method = new ReflectionMethod(Dispatcher::class, '_normalizeArguments');
        $method->setAccessible(true);

        $this->assertSame(
            ['reports', 'send-emails', '2026-12-03', 'ABC', '--since', '2026-01-01'],
            $method->invoke(null, ['Reports', 'send_emails', '2026-12-03', 'ABC', '--since', '2026-01-01'])
        );
    }

    // isRunning() returned find()'s Collection as a bool: a TypeError; on
    // Windows wmic is gone and a PID was never found
    public function testProcessManagerIsRunning(): void {
        $manager = new ProcessManager();

        $this->assertTrue($manager->isRunning(getmypid())); // v1.6.0: TypeError
        $this->assertFalse($manager->isRunning(999999999));
        $this->assertSame(getmypid(), $manager->get(getmypid())->getId());
    }

    // The daemon methods were named __start(), __stop(), __status(),
    // __isRunning(): the service command's start() and stop() did not exist
    public function testServiceDaemonMethods(): void {
        $service = new class(['registryAlias' => 'maintenance-test-' . bin2hex(random_bytes(4))]) extends Service {};

        $this->assertNull($service->status()); // v1.6.0: BadMethodCallException
        $this->assertFalse($service->isRunning());
        $this->assertTrue(method_exists($service, 'start') && method_exists($service, 'stop'));
    }

    // Configure::load('app') read ".app.php"
    public function testConfigureLoad(): void {
        file_put_contents($this->_root . 'maintenance_app.php', "<?php\nreturn ['MaintenanceTest' => ['loaded' => true]];\n");
        Configure::config('maintenance', new PhpConfig($this->_root));

        $this->assertTrue(Configure::load('maintenance_app', 'maintenance')); // v1.6.0: exception, ".maintenance_app.php"
        $this->assertTrue(Configure::read('MaintenanceTest.loaded'));
        Configure::delete('MaintenanceTest');
    }

}
