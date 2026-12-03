<?php
/**
 * NATAPHP – the Cache middleware stores only safe methods and responses of no single request.
 */

namespace Nata\Test\Http;

use Nata\Http\Middleware\Cache;
use Nata\Http\Request;
use Nata\Http\Response;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * POST was cached by default with a key without the body: the second POST to a URL
 * got the first one's response, cookies included, without the action running.
 */
class CacheMiddlewareTest extends TestCase {

    private array $_server = [];

    protected function setUp(): void {
        $this->_server = $_SERVER;
    }

    protected function tearDown(): void {
        $_SERVER = $this->_server;
    }

    private function _methodAllowed(string $method): bool {
        $_SERVER['REQUEST_METHOD'] = $method;
        $request = (new ReflectionClass(Request::class))->newInstanceWithoutConstructor();

        return (new ReflectionMethod(Cache::class, '_isMethodAllowed'))->invoke(new Cache(), $request);
    }

    private function _cacheable(Response $response): bool {
        return (new ReflectionMethod(Cache::class, '_isCacheable'))->invoke(new Cache(), $response);
    }

    public function testOnlySafeMethodsByDefault(): void {
        $this->assertTrue($this->_methodAllowed('GET'));
        $this->assertTrue($this->_methodAllowed('HEAD'));
        $this->assertFalse($this->_methodAllowed('POST'));
        $this->assertFalse($this->_methodAllowed('DELETE'));
    }

    public function testOnlyA200WithoutCookies(): void {
        $this->assertTrue($this->_cacheable(new Response()));
        $this->assertFalse($this->_cacheable((new Response())->statusCode(404)));
        $this->assertFalse($this->_cacheable((new Response())->statusCode(302)));

        $response = new Response();
        $response->cookie(['name' => 'csrfToken', 'value' => 'abc']);
        $this->assertFalse($this->_cacheable($response));
    }

}
