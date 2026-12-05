<?php
/**
 * NATAPHP – the installation's settings from the .env (APP_DEBUG,
 * APP_DEVELOPMENT, DB_CONFIG, DB_TEST_NAME) instead of config/local.inc.php.
 */

namespace Nata\Test\Core;

use Nata\Core\Configure;
use PHPUnit\Framework\TestCase;

class ConfigureEnvTest extends TestCase {

    private const VARIABLES = ['APP_DEBUG', 'APP_DEVELOPMENT', 'DB_CONFIG', 'DB_TEST_NAME'];

    private array $_saved = [];

    protected function setUp(): void {
        foreach (self::VARIABLES as $variable) {
            $this->_saved[$variable] = [$_SERVER[$variable] ?? null, $_ENV[$variable] ?? null];
            unset($_SERVER[$variable], $_ENV[$variable]);
        }
        $this->_saved['config'] = [Configure::read('debug'), Configure::read('development'), Configure::read('Database')];
    }

    protected function tearDown(): void {
        foreach (self::VARIABLES as $variable) {
            [$server, $env] = $this->_saved[$variable];
            unset($_SERVER[$variable], $_ENV[$variable]);
            if ($server !== null) {
                $_SERVER[$variable] = $server;
            }
            if ($env !== null) {
                $_ENV[$variable] = $env;
            }
        }
        [$debug, $development, $database] = $this->_saved['config'];
        Configure::write('debug', $debug);
        Configure::write('development', $development);
        Configure::write('Database', $database);
    }

    public function testTheEnvSetsTheValues(): void {
        $_SERVER['APP_DEBUG'] = 'true';
        $_SERVER['APP_DEVELOPMENT'] = 'off';
        $_ENV['DB_CONFIG'] = 'development';
        $_SERVER['DB_TEST_NAME'] = ' app_test ';

        Configure::writeFromEnv();

        $this->assertTrue(Configure::read('debug'));
        $this->assertFalse(Configure::read('development'));
        $this->assertSame('development', Configure::read('Database.config'));
        $this->assertSame('app_test', Configure::read('Database.testName'));
    }

    // Without the variables (or empty, or not a boolean) the values are kept:
    // an app without them behaves as before
    public function testMissingOrInvalidVariablesKeepTheValues(): void {
        Configure::write('debug', false);
        Configure::write('development', true);
        Configure::write('Database.config', 'default');
        $_SERVER['APP_DEBUG'] = '';
        $_SERVER['APP_DEVELOPMENT'] = 'maybe';

        Configure::writeFromEnv();

        $this->assertFalse(Configure::read('debug'));
        $this->assertTrue(Configure::read('development'));
        $this->assertSame('default', Configure::read('Database.config'));
    }

}
