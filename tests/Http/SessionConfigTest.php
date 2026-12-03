<?php
/**
 * NATAPHP – session timeout given as a string, SameSite of the session cookie.
 */

namespace Nata\Test\Http;

use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\Http\Session;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * - A string timeout ('2 hours') was read with (new Time())->inSeconds('2 hours'),
 *   which ignores the argument: 0 seconds, so the cookie lasted only until the
 *   browser closed and the GC lifetime was 0.
 * - The session cookie had no SameSite, so it went with cross-site POSTs.
 */
class SessionConfigTest extends TestCase {

    protected function tearDown(): void {
        Configure::delete('Session');
    }

    private function timeoutInSeconds($timeout): int {
        $session = (new \ReflectionClass(Session::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(Session::class, '_getTimeoutInSeconds');
        return $method->invoke($session, $timeout);
    }

    public function testTimeoutInMinutes(): void {
        $this->assertSame(1800, $this->timeoutInSeconds(30));
        $this->assertSame(1800, $this->timeoutInSeconds('30'));
    }

    public function testTimeoutAsString(): void {
        $this->assertEqualsWithDelta(7200, $this->timeoutInSeconds('2 hours'), 1); // v1.4.0: 0
        $this->assertEqualsWithDelta(7200, $this->timeoutInSeconds('+2 hours'), 1);
        $this->assertEqualsWithDelta(14 * 86400, $this->timeoutInSeconds('+14 days'), 3600);
    }

    public function testInvalidTimeoutIsRefused(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->timeoutInSeconds('not a time');
    }

    /**
     * The configuration create() builds, without starting anything.
     */
    private function createdConfig(array $config): array {
        Configure::write('Session', ['defaults' => 'php']);
        $session = new class([]) extends Session {
            public static array $built = [];
            public function __construct(array $config = []) {
                static::$built = $config;
            }
        };
        $session::create($config);
        return $session::$built;
    }

    public function testSessionCookieIsSameSiteLax(): void {
        $samesite = ini_get('session.cookie_samesite');
        ini_set('session.cookie_samesite', '');
        try {
            $config = $this->createdConfig([]);
            $this->assertSame('Lax', $config['ini']['session.cookie_samesite'] ?? null); // v1.4.0: not set

            $strict = $this->createdConfig(['ini' => ['session.cookie_samesite' => 'Strict']]);
            $this->assertSame('Strict', $strict['ini']['session.cookie_samesite']);
        } finally {
            ini_set('session.cookie_samesite', $samesite);
        }
    }

}
