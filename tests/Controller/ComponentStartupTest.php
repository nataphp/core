<?php
/**
 * NATAPHP – components in $components get their startup; method override cannot skip the CSRF check.
 */

namespace Nata\Test\Controller;

use InvalidCsrfTokenException;
use Nata\Controller\Controller;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CsrfDeclaredController extends Controller {
    public $components = ['Csrf'];
    public function save() {}
}

class CsrfInBeforeFilterController extends Controller {
    public function beforeFilter() {
        $this->loadComponent('Csrf');
    }
    public function save() {}
}

/**
 * - Components declared in $components were loaded after the startup events:
 *   Auth and Csrf declared there never ran, and the action ran unprotected.
 * - A POST with _method=GET (or any other value) stopped being a POST, kept its
 *   data, and the Csrf component, which checked only PUT/POST/DELETE/PATCH,
 *   skipped the token.
 */
class ComponentStartupTest extends TestCase {

    private array $_server = [];

    protected function setUp(): void {
        $this->_server = $_SERVER;
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
    }

    protected function tearDown(): void {
        $_SERVER = $this->_server;
        $_POST = [];
        $_COOKIE = [];
    }

    /**
     * A POST with the CSRF cookie and no token in the body (a forged request).
     */
    private function _forgedPost(array $post = []): Request {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = $post + ['title' => 'x'];
        $_COOKIE = ['csrfToken' => 'abc'];
        $request = new Request('/posts/save');
        $request->params = ['controller' => 'posts', 'action' => 'save', 'plugin' => null, 'pass' => []];

        return $request;
    }

    public static function controllers(): array {
        return [
            'declared in $components' => [CsrfDeclaredController::class],
            'loaded in beforeFilter' => [CsrfInBeforeFilterController::class],
        ];
    }

    #[DataProvider('controllers')]
    public function testForgedPostIsRejected(string $class): void {
        $controller = new $class($this->_forgedPost(), new Response());

        $this->expectException(InvalidCsrfTokenException::class);
        $controller->startupProcess();
    }

    #[DataProvider('controllers')]
    public function testMethodOverrideDoesNotSkipTheToken(string $class): void {
        $controller = new $class($this->_forgedPost(['_method' => 'GET']), new Response());

        $this->expectException(InvalidCsrfTokenException::class);
        $controller->startupProcess();
    }

    public function testOverrideOnlyToPutPatchOrDelete(): void {
        $expected = ['DELETE' => 'DELETE', 'put' => 'PUT', 'PATCH' => 'PATCH', 'GET' => 'POST', 'FOO' => 'POST', 'HEAD' => 'POST'];
        foreach ($expected as $override => $method) {
            $request = $this->_forgedPost(['_method' => $override]);

            $this->assertSame($method, $request->getMethod(), $override);
            $this->assertNull($request->data('_method'));
            $this->assertSame('x', $request->data('title'));
        }
    }

}
