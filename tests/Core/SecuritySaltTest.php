<?php
/**
 * Security.salt from the .env (SECURITY_SALT), and an error when the salt is
 * empty or a known placeholder: the apps' bootstrap replaced the Security
 * array, and two apps used CakePHP's public default.
 */

namespace Nata\Test\Core;

use Nata\Core\Configure;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class SecuritySaltTest extends TestCase {

    private const VARIABLES = ['SECURITY_SALT', 'APP_SECURITY_SALT'];

    private const SALT = '9f2c4e7a1b3d5f60718293a4b5c6d7e8f9012345';

    private array $_saved = [];

    private array $_errors = [];

    protected function setUp(): void {
        foreach (self::VARIABLES as $variable) {
            $this->_saved[$variable] = [$_SERVER[$variable] ?? null, $_ENV[$variable] ?? null];
            unset($_SERVER[$variable], $_ENV[$variable]);
        }
        $this->_saved['config'] = [Configure::read('debug'), Configure::read('Security')];
        $this->_errors = [];
        set_error_handler(function (int $code, string $message): bool {
            $this->_errors[] = [$code, $message];
            return true;
        }, E_USER_WARNING | E_USER_DEPRECATED);
    }

    protected function tearDown(): void {
        restore_error_handler();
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
        [$debug, $security] = $this->_saved['config'];
        Configure::write('debug', $debug);
        Configure::delete('Security');
        if ($security !== null) {
            Configure::write('Security', $security);
        }
    }

    public function testWriteFromEnvSetsTheSalt(): void {
        $_SERVER['SECURITY_SALT'] = ' ' . self::SALT . ' ';

        Configure::writeFromEnv();

        $this->assertSame(self::SALT, Configure::read('Security.salt'));
    }

    // The bootstrap writes the whole Security array after writeFromEnv()
    public function testTheSaltIsWrittenAgainWhenTheBootstrapDroppedIt(): void {
        $_SERVER['SECURITY_SALT'] = self::SALT;
        Configure::writeFromEnv();
        Configure::write('Security', ['level' => 'medium']);

        Configure::checkSecuritySalt(true);

        $this->assertSame(self::SALT, Configure::read('Security.salt'));
        $this->assertSame('medium', Configure::read('Security.level'));
        $this->assertSame([], $this->_errors);
    }

    public function testASaltSetInTheBootstrapIsKept(): void {
        $_SERVER['SECURITY_SALT'] = self::SALT;
        Configure::write('Security', ['salt' => strrev(self::SALT)]);

        Configure::checkSecuritySalt(true);

        $this->assertSame(strrev(self::SALT), Configure::read('Security.salt'));
    }

    public function testTheOldNameStillWorksButIsDeprecated(): void {
        $_ENV['APP_SECURITY_SALT'] = self::SALT;
        Configure::write('Security', []);

        Configure::writeSecuritySaltFromEnv();

        $this->assertSame(self::SALT, Configure::read('Security.salt'));
        $this->assertSame(E_USER_DEPRECATED, $this->_errors[0][0] ?? null);
        $this->assertStringContainsString('SECURITY_SALT', $this->_errors[0][1]);
    }

    public function testWithoutDebugAWeakSaltStopsTheApp(): void {
        Configure::write('debug', false);
        Configure::write('Security', ['salt' => 'DYhG93b0qyJfIxf2guVoUubWwvniR2G0FgaC9mi']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SECURITY_SALT');
        Configure::checkSecuritySalt(true);
    }

    public function testWithoutDebugAMissingSaltStopsTheApp(): void {
        Configure::write('debug', false);
        Configure::write('Security', ['level' => 'medium']);

        $this->expectException(RuntimeException::class);
        Configure::checkSecuritySalt(true);
    }

    public function testWithDebugAWeakSaltIsAWarning(): void {
        Configure::write('debug', true);
        Configure::write('Security', ['salt' => 'change-me-in-env']);

        Configure::checkSecuritySalt(true);

        $this->assertSame(E_USER_WARNING, $this->_errors[0][0] ?? null);
    }

    public function testKnownPlaceholdersAreWeak(): void {
        foreach (['', '  ', null, '__SALT__', 'changeme', 'change-me-in-env', 'changeme-use-a-random-string',
            'DYhG93b0qyJfIxf2guVoUubWwvniR2G0FgaC9mi'] as $salt) {
            $this->assertTrue(Configure::isWeakSalt($salt), var_export($salt, true));
        }
        $this->assertFalse(Configure::isWeakSalt(self::SALT));
    }

}
