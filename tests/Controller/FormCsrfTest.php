<?php
/**
 * NATAPHP-11 – a non-AJAX form in a controller without the Csrf component:
 * the Form component loaded Csrf and called validate(), which did not exist
 * (fatal error). Since 2.0 the token comes from the CsrfProtection middleware;
 * without it, the form checks the request itself.
 */

namespace Nata\Test\Controller;

use InvalidCsrfTokenException;
use Nata\Controller\Controller;
use Nata\Core\Configure;
use Nata\Http\Middleware\CsrfProtection;
use Nata\Http\Request;
use Nata\Http\Response;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class FormWithoutCsrfController extends Controller {
    public function edit() {}
}

class FormCsrfTest extends TestCase {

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

    private function _controller(string $method, array $cookies = []): Controller {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_POST = $method === 'POST' ? ['title' => 'x'] : [];
        $_COOKIE = $cookies;
        $request = new Request('/posts/edit');
        $request->params = ['controller' => 'posts', 'action' => 'edit', 'plugin' => null, 'pass' => []];

        return new FormWithoutCsrfController($request, new Response());
    }

    /**
     * What the Form component does for a non-AJAX form.
     */
    private function _setCsrfField(Controller $controller): object {
        $form = new class {
            public array $loaded = [];
            public function elements() { return $this; }
            public function has($name) { return false; }
            public function attributes() { return $this; }
            public function set($name, $value) { return $this; }
            public function load(array $element) { $this->loaded[] = $element; return $this; }
        };
        $method = new ReflectionMethod($controller->loadComponent('Form'), '_setCsrfField');
        $method->setAccessible(true);
        $method->invoke($controller->components()->get('Form'), $form);

        return $form;
    }

    public function testGetSetsTheTokenAndTheField(): void {
        $controller = $this->_controller('GET');
        $form = $this->_setCsrfField($controller);

        $this->assertSame('checked', $controller->request->params[CsrfProtection::STATUS_PARAM]);
        $token = $controller->request->params['_csrfToken'] ?? null;
        $this->assertNotEmpty($token);
        $this->assertSame('_csrfToken', $form->loaded[0]['name']);
        $this->assertSame($token, $form->loaded[0]['value']);
    }

    public function testForgedPostIsRejected(): void {
        $controller = $this->_controller('POST', ['csrfToken' => 'abc']);

        $this->expectException(InvalidCsrfTokenException::class);
        $this->_setCsrfField($controller);
    }

    public function testTheMiddlewareTokenIsUsed(): void {
        $controller = $this->_controller('GET', ['csrfToken' => 'abc']);
        $controller->request->params[CsrfProtection::STATUS_PARAM] = 'checked';
        $controller->request->params['_csrfToken'] = 'abc';

        $this->assertSame('abc', $this->_setCsrfField($controller)->loaded[0]['value']);
    }

    public function testSkippedByTheAppNoFieldNoCheck(): void {
        $controller = $this->_controller('POST');
        $controller->request->params[CsrfProtection::STATUS_PARAM] = 'skipped';

        $this->assertSame([], $this->_setCsrfField($controller)->loaded);
    }

}
