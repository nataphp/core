<?php
/**
 * NataPHP 2.0 – CSRF moved from the Csrf component to the CsrfProtection
 * middleware: it checks the token before the controller runs, so it no longer
 * depends on where (or when) a controller loaded the component.
 */

namespace Nata\Test\Http;

use InvalidArgumentException;
use InvalidCsrfTokenException;
use Nata\Core\Configure;
use Nata\Http\Middleware\CsrfProtection;
use Nata\Http\MiddlewareQueue;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The end of the queue: records that the request got there.
 */
class CsrfReachedAction implements MiddlewareInterface {
    public bool $reached = false;
    public function process(Request $request, Response $response, Runner $next) {
        $this->reached = true;
        return $response;
    }
}

class CsrfProtectionTest extends TestCase {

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

    private function _request(string $method, array $post = [], array $cookies = [], array $server = []): Request {
        $_SERVER['REQUEST_METHOD'] = $method;
        foreach ($server as $name => $value) {
            $_SERVER[$name] = $value;
        }
        $_POST = $post;
        $_COOKIE = $cookies;
        $request = new Request('/posts/save');
        $request->params = ['controller' => 'Posts', 'action' => 'save', 'plugin' => null, 'pass' => []];

        return $request;
    }

    /**
     * Runs the request through the middleware; returns whether the action was reached.
     */
    private function _run(Request $request, Response $response, array $options = []): bool {
        $action = new CsrfReachedAction();
        (new Runner())->run(new MiddlewareQueue([new CsrfProtection($options), $action]), $request, $response);

        return $action->reached;
    }

    public function testGetWithoutCookieSetsTheToken(): void {
        $request = $this->_request('GET');
        $response = new Response();

        $this->assertTrue($this->_run($request, $response));
        $cookie = $response->cookie('csrfToken');
        $this->assertNotEmpty($cookie['value']);
        $this->assertSame($cookie['value'], $request->params['_csrfToken']);
        $this->assertSame('strict', $cookie['sameSite']);
        $this->assertSame('checked', $request->params[CsrfProtection::STATUS_PARAM]);
    }

    public function testGetWithCookieKeepsIt(): void {
        $request = $this->_request('GET', [], ['csrfToken' => 'abc']);
        $response = new Response();

        $this->assertTrue($this->_run($request, $response));
        $this->assertSame('abc', $request->params['_csrfToken']);
        $this->assertNull($response->cookie('csrfToken'));
    }

    public static function unsafeMethods(): array {
        return [['POST'], ['PUT'], ['PATCH'], ['DELETE']];
    }

    #[DataProvider('unsafeMethods')]
    public function testForgedRequestNeverReachesTheAction(string $method): void {
        $action = new CsrfReachedAction();
        try {
            (new Runner())->run(
                new MiddlewareQueue([new CsrfProtection(), $action]),
                $this->_request($method, ['title' => 'x', '_csrfToken' => 'forged'], ['csrfToken' => 'abc']),
                new Response()
            );
            $this->fail('A forged ' . $method . ' went through');
        } catch (InvalidCsrfTokenException $exception) {
            $this->assertFalse($action->reached);
        }
    }

    public function testPostWithoutCookieIsRejected(): void {
        $this->expectException(InvalidCsrfTokenException::class);
        $this->_run($this->_request('POST', ['_csrfToken' => 'abc']), new Response());
    }

    public function testMethodOverrideDoesNotSkipTheToken(): void {
        $this->expectException(InvalidCsrfTokenException::class);
        $this->_run($this->_request('POST', ['_method' => 'GET', 'title' => 'x'], ['csrfToken' => 'abc']), new Response());
    }

    public function testTokenInTheFormField(): void {
        $request = $this->_request('POST', ['title' => 'x', '_csrfToken' => 'abc'], ['csrfToken' => 'abc']);

        $this->assertTrue($this->_run($request, new Response()));
        $this->assertNull($request->data('_csrfToken'), 'the token is not left in the data');
        $this->assertSame('x', $request->data('title'));
    }

    public function testTokenInTheHeader(): void {
        $request = $this->_request('POST', ['title' => 'x'], ['csrfToken' => 'abc'], ['HTTP_X_CSRF_TOKEN' => 'abc']);

        $this->assertTrue($this->_run($request, new Response()));
    }

    public function testSkipLeavesTheRequestAlone(): void {
        $seen = null;
        $skip = function (Request $request) use (&$seen) {
            $seen = $request->params['controller'];
            return true;
        };
        $request = $this->_request('POST', ['title' => 'x']);
        $response = new Response();

        $this->assertTrue($this->_run($request, $response, ['skip' => $skip]));
        $this->assertSame('Posts', $seen, 'skip sees the routing params');
        $this->assertSame('skipped', $request->params[CsrfProtection::STATUS_PARAM]);
        $this->assertNull($response->cookie('csrfToken'));
        $this->assertArrayNotHasKey('_csrfToken', $request->params);
    }

    public function testSkipFalseChecks(): void {
        $this->expectException(InvalidCsrfTokenException::class);
        $this->_run($this->_request('POST', ['title' => 'x'], ['csrfToken' => 'abc']), new Response(), ['skip' => fn () => false]);
    }

    public function testConfig(): void {
        $request = $this->_request('GET');
        $response = new Response();
        $this->_run($request, $response, ['cookieName' => 'xsrf', 'expiry' => '+90 days', 'sameSite' => 'lax']);

        $cookie = $response->cookie('xsrf');
        $this->assertGreaterThan(time() + 89 * 86400, (int)(string)$cookie['expire']->format('U'));
        $this->assertSame('lax', $cookie['sameSite']);
    }

    public function testSkipMustBeCallable(): void {
        $this->expectException(InvalidArgumentException::class);
        new CsrfProtection(['skip' => 'not a function']);
    }

}
