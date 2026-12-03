<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Test\Routing;

use Nata\Cache\Cache;
use Nata\Routing\Router;
use PHPUnit\Framework\TestCase;

/**
 * Router::parse() and the request host. It read SERVER_HOST, which no server
 * sets: scopes by host never matched in the scope filter, and the routing
 * cache kept one answer per URL for every host.
 */
class RouterHostTest extends TestCase {

    const CACHE = 'router_host_test';

/**
 * $_SERVER before the test.
 *
 * @var array
 */
    protected array $_server;

/**
 * Clean routes.
 *
 * @return void
 */
    protected function setUp(): void {
        $this->_server = $_SERVER;
        Router::reload();
    }

/**
 * Restore $_SERVER, the routes and the routing cache.
 *
 * @return void
 */
    protected function tearDown(): void {
        $_SERVER = $this->_server;
        if (Router::cache()) {
            Cache::clear(false, self::CACHE);
        }
        Router::cache(null);
        Router::reload();
    }

/**
 * Serve a request on a host.
 *
 * @param string $host Host.
 * @return void
 */
    protected function _host(string $host): void {
        $_SERVER['SERVER_NAME'] = $host;
        $_SERVER['HTTP_HOST'] = $host;
    }

/**
 * With the routing cache, a URL parsed on one host is not the answer on another.
 *
 * @return void
 */
    public function testTheCacheKeepsOneAnswerPerHost(): void {
        Cache::config(self::CACHE, ['engine' => ['File'], 'path' => TMP . 'cache' . DS, 'prefix' => 'router_host_', 'duration' => 60]);
        Cache::clear(false, self::CACHE);
        Router::cache(self::CACHE);
        Router::scope('site.test', function () {
            Router::connect('/', ['controller' => 'pages', 'action' => 'home']);
        });

        $this->_host('site.test');
        $this->assertSame('pages', Router::parse('/')['controller']);

        $this->_host('other.test');
        $this->assertNull(Router::parse('/')['controller']);
    }

/**
 * The host is HTTP_HOST without the port: behind nginx SERVER_NAME is the
 * server block's first name, not the host asked for.
 *
 * @return void
 */
    public function testTheHostIsTheHostAskedFor(): void {
        Router::scope('freguesia.site.test', function () {
            Router::connect('/', ['controller' => 'pages', 'action' => 'home']);
        });

        $_SERVER['SERVER_NAME'] = '*.site.test';
        $_SERVER['HTTP_HOST'] = 'Freguesia.site.test:8443';

        $this->assertSame('freguesia.site.test', Router::host());
        $this->assertSame('pages', Router::parse('/')['controller']);

        unset($_SERVER['HTTP_HOST']);
        $_SERVER['SERVER_NAME'] = 'freguesia.site.test';
        $this->assertSame('freguesia.site.test', Router::host(), 'SERVER_NAME without a Host header');
    }

/**
 * On its host, a host and path scope is tried before the routes outside
 * scopes, like a path scope; on another host it does not answer.
 *
 * @return void
 */
    public function testAHostScopeIsTriedFirstOnItsHost(): void {
        Router::connect('/:controller', ['action' => 'index']);
        Router::scope('site.test/blog', function () {
            Router::connect('/', ['controller' => 'posts', 'action' => 'index']);
        });

        $this->_host('site.test');
        $this->assertSame('posts', Router::parse('/blog')['controller']);

        $this->_host('other.test');
        $this->assertSame('blog', Router::parse('/blog')['controller']);
    }

}
