<?php
/**
 * NATAPHP-17 – the cron dispatcher included config/core.inc.php without
 * checking: the apps have none (they configure in the .env and
 * bootstrap.inc.php), so bin/cron.php failed at once.
 */

namespace Nata\Test\Cron;

use Nata\Core\Configure;
use Nata\Cron\Dispatcher;
use PHPUnit\Framework\TestCase;

class CronBootstrapTestDispatcher extends Dispatcher {
    protected function _configDir() {
        return dirname(__DIR__) . DS . 'test_app' . DS . 'config_cron' . DS;
    }
    public function bootstrap() {
        return $this->_bootstrap();
    }
}

class CronBootstrapTest extends TestCase {

    private array $_saved = [];

    protected function setUp(): void {
        foreach (['debug', 'development', 'Cache', 'maintenance', 'Error', 'Exception', 'App', 'CronTest'] as $key) {
            $this->_saved[$key] = Configure::read($key);
        }
    }

    protected function tearDown(): void {
        foreach ($this->_saved as $key => $value) {
            Configure::write($key, $value);
        }
        Configure::delete('CronTest');
        restore_error_handler();
        restore_exception_handler();
    }

    public function testAnAppWithoutCoreIncBoots(): void {
        $dispatcher = new CronBootstrapTestDispatcher([], false);

        $this->assertTrue($dispatcher->bootstrap());
        $this->assertTrue(Configure::read('CronTest.bootstrapped'));
        $this->assertFalse(Configure::read('debug'), 'the same safe defaults as the console');
        $this->assertSame('\Nata\Cron\ErrorHandler::handleError', Configure::read('Error.cronHandler'));
    }

}
