<?php
/**
 * NATAPHP – components in $components get their startup; method override cannot skip the CSRF check.
 */

namespace Nata\Test\Controller;

use Nata\Controller\Component;
use Nata\Controller\Controller;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StartupRecorderComponent extends Component {
    public static array $started = [];
    public function startup($event) {
        static::$started[] = get_class($this->_controller);
    }
}

class RecorderDeclaredController extends Controller {
    public $components = [StartupRecorderComponent::class];
    public function save() {}
}

class RecorderInBeforeFilterController extends Controller {
    public function beforeFilter() {
        $this->loadComponent(StartupRecorderComponent::class);
    }
    public function save() {}
}

/**
 * - Components declared in $components were loaded after the startup events:
 *   Auth and Csrf declared there never ran, and the action ran unprotected.
 * - A POST with _method=GET (or any other value) stopped being a POST and kept
 *   its data (the CSRF check, which skips GET, skipped the token).
 */
class ComponentStartupTest extends TestCase {

    private array $_server = [];

    protected function setUp(): void {
        $this->_server = $_SERVER;
        StartupRecorderComponent::$started = [];
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
    }

    protected function tearDown(): void {
        $_SERVER = $this->_server;
        $_POST = [];
        $_COOKIE = [];
    }

    private function _post(array $post = []): Request {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = $post + ['title' => 'x'];
        $request = new Request('/posts/save');
        $request->params = ['controller' => 'posts', 'action' => 'save', 'plugin' => null, 'pass' => []];

        return $request;
    }

    public static function controllers(): array {
        return [
            'declared in $components' => [RecorderDeclaredController::class],
            'loaded in beforeFilter' => [RecorderInBeforeFilterController::class],
        ];
    }

    #[DataProvider('controllers')]
    public function testTheComponentGetsItsStartup(string $class): void {
        (new $class($this->_post(), new Response()))->startupProcess();

        $this->assertSame([$class], StartupRecorderComponent::$started);
    }

    public function testOverrideOnlyToPutPatchOrDelete(): void {
        $expected = ['DELETE' => 'DELETE', 'put' => 'PUT', 'PATCH' => 'PATCH', 'GET' => 'POST', 'FOO' => 'POST', 'HEAD' => 'POST'];
        foreach ($expected as $override => $method) {
            $request = $this->_post(['_method' => $override]);

            $this->assertSame($method, $request->getMethod(), $override);
            $this->assertNull($request->data('_method'));
            $this->assertSame('x', $request->data('title'));
        }
    }

}
