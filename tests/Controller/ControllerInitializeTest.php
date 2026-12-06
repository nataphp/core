<?php
/**
 * NATAPHP-18 – Controller::initialize() was never called, so what an app put
 * there (loadComponent('Csrf'), layouts, view vars) silently did not run.
 * It was removed in 2.0: a controller that still has one fails on construction.
 */

namespace Nata\Test\Controller;

use LogicException;
use Nata\Controller\Controller;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use PHPUnit\Framework\TestCase;

class WithInitializeController extends Controller {
    public function initialize() {}
}

class WithoutInitializeController extends Controller {
    public function index() {}
}

class ExtendsWithInitializeController extends WithInitializeController {
}

class ControllerInitializeTest extends TestCase {

    protected function setUp(): void {
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
    }

    private function _request(): Request {
        $request = new Request('/posts/index');
        $request->params = ['controller' => 'posts', 'action' => 'index', 'plugin' => null, 'pass' => []];

        return $request;
    }

    public function testTheBaseControllerHasNoInitialize(): void {
        $this->assertFalse(method_exists(Controller::class, 'initialize'));
        $this->assertInstanceOf(Controller::class, new WithoutInitializeController($this->_request(), new Response()));
    }

    public function testAControllerWithInitializeFails(): void {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(WithInitializeController::class . '::initialize() is no longer supported');
        new WithInitializeController($this->_request(), new Response());
    }

    public function testInheritedInitializeFailsToo(): void {
        $this->expectException(LogicException::class);
        new ExtendsWithInitializeController($this->_request(), new Response());
    }

}
