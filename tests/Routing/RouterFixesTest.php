<?php
/**
 * NATAPHP – Router::redirect() with a URL string, route keys that start the
 * same, host scopes with a port.
 */

namespace Nata\Test\Routing;

use Nata\Core\Configure;
use Nata\Http\Response;
use Nata\Routing\Route\Redirect;
use Nata\Routing\Router;
use PHPUnit\Framework\TestCase;

class RouterFixesTest extends TestCase {

    protected array $_server;

    protected function setUp(): void {
        $this->_server = $_SERVER;
        Router::reload();
    }

    protected function tearDown(): void {
        $_SERVER = $this->_server;
        Router::reload();
    }

    private function host(string $host): void {
        $_SERVER['HTTP_HOST'] = $host;
        $_SERVER['SERVER_NAME'] = $host;
    }

    // The documented Router::redirect('/posts/*', 'http://...') was a TypeError
    // that broke the whole routes file
    public function testRedirectToAUrlString(): void {
        Router::redirect('/posts/*', 'https://example.org/novo', ['status' => 302]);

        $route = end(Router::$routes);
        $this->assertInstanceOf(Redirect::class, $route);

        $route->stop = false;
        $route->response = new class extends Response {
            public array $sent = [];
            public function send() {
                $this->sent = ['status' => $this->statusCode(), 'location' => $this->header()['Location'] ?? null];
            }
        };
        $route->parse('/posts/1');

        $this->assertSame(['status' => 302, 'location' => 'https://example.org/novo'], $route->response->sent);
    }

    // str_replace() wrote ":id" inside ":idx": /p/5/5x instead of /p/5/7
    public function testKeysThatStartTheSame(): void {
        Configure::write('App.base', '');
        Router::connect('/p/:id/:idx', ['controller' => 'posts', 'action' => 'view']);

        $this->assertSame('/p/5/7', Router::url(['controller' => 'posts', 'action' => 'view', 'id' => 5, 'idx' => 7]));
    }

    // Documented in src/Routing/README.md ("Which route answers: scopes
    // first"): a matching scope is tried before routes declared outside it;
    // a route declared inside the scope, before its catch-all, wins
    public function testAMatchingScopeIsTriedFirst(): void {
        Router::connect('/admin/login', ['controller' => 'users', 'action' => 'login']);
        Router::scope('/admin', ['prefix' => 'admin'], function () {
            Router::connect('/*', ['controller' => 'pages', 'action' => 'display']);
        });
        $this->assertSame('pages', Router::parse('/admin/login')['controller']);

        Router::reload();
        Router::scope('/admin', ['prefix' => 'admin'], function () {
            Router::connect('/login', ['controller' => 'users', 'action' => 'login']);
            Router::connect('/*', ['controller' => 'pages', 'action' => 'display']);
        });
        $this->assertSame('users', Router::parse('/admin/login')['controller']);
        $this->assertSame('pages', Router::parse('/admin/other')['controller']);
    }

    // The scope kept the port ("localhost:8765"), Router::host() has none
    public function testHostScopeWithAPort(): void {
        Router::scope('localhost:8765', function () {
            Router::connect('/', ['controller' => 'pages', 'action' => 'home']);
        });
        Router::scope('site.local:8080/blog', function () {
            Router::connect('/', ['controller' => 'posts', 'action' => 'index']);
        });

        $this->host('localhost:8765');
        $this->assertSame('pages', Router::parse('/')['controller']); // v1.6.0: null

        $this->host('site.local:8080');
        $this->assertSame('posts', Router::parse('/blog')['controller']); // v1.6.0: null

        $this->host('other.local');
        $this->assertNull(Router::parse('/blog')['controller']);
    }

}
