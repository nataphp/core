<?php
/**
 * NATAPHP – the Response an action returns is the one sent; Range requests
 * of Response::file().
 */

namespace Nata\Test\Http;

use Nata\Core\Configure;
use Nata\Http\BaseApplication;
use Nata\Http\MiddlewareQueue;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class ResponseFixesTest extends TestCase {

    private array $_server;

    private string $_file;

    protected function setUp(): void {
        $this->_server = $_SERVER;
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
        $this->_file = tempnam(sys_get_temp_dir(), 'nata');
        file_put_contents($this->_file, '0123456789abcdefghij'); // 20 bytes
    }

    protected function tearDown(): void {
        $_SERVER = $this->_server;
        Configure::delete('Session');
        @unlink($this->_file);
    }

    // BaseApplication::process() ignored what the dispatcher returned: an action
    // returning (new Response())->json(...) sent the original, empty response
    public function testTheResponseTheActionReturnsIsSent(): void {
        $loader = require ROOT . 'vendor' . DS . 'autoload.php';
        $loader->addPsr4('App\\', dirname(__DIR__) . DS . 'test_app' . DS . 'src' . DS);

        $request = new Request('/json_replies/index', false);
        $request->params = ['plugin' => null, 'prefix' => null, 'controller' => 'json_replies', 'action' => 'index', 'pass' => [], 'named' => []];
        $application = (new ReflectionClass(BaseApplication::class))->newInstanceWithoutConstructor();

        $response = (new Runner())->run(new MiddlewareQueue([$application]), $request, new Response());

        $this->assertSame('{"ok":true}', $response->body()); // v1.6.0: null
    }

    /**
     * Body file() would send for a Range header: [status, headers, body].
     */
    private function download(?string $range): array {
        if ($range === null) {
            unset($_SERVER['HTTP_RANGE']);
        } else {
            $_SERVER['HTTP_RANGE'] = $range;
        }

        $response = new class extends Response {
            public function sendFile() {
                if (!$this->_file) {
                    return null;
                }
                $this->_sendFile($this->_file);
                return $this->_body;
            }
            protected function _isActive() {
                return true;
            }
            protected function _flushBuffer() {
            }
        };
        $response->file($this->_file, ['download' => true]);

        $headers = $response->header();
        return [
            $response->statusCode(),
            $headers['Content-Range'] ?? null,
            (string)($headers['Content-Length'] ?? ''),
            $response->sendFile(),
        ];
    }

    public function testRangeSendsOnlyTheRange(): void {
        $this->assertSame([206, 'bytes 10-14/20', '5', 'abcde'], $this->download('bytes=10-14')); // v1.6.0: the whole file
        $this->assertSame([206, 'bytes 15-19/20', '5', 'fghij'], $this->download('bytes=15-'));
        $this->assertSame([206, 'bytes 15-19/20', '5', 'fghij'], $this->download('bytes=-5')); // v1.6.0: TypeError
        $this->assertSame([206, 'bytes 18-19/20', '2', 'ij'], $this->download('bytes=18-99'));
    }

    public function testUnsatisfiableRange(): void {
        [$status, $contentRange, $length, $body] = $this->download('bytes=50-60'); // v1.6.0: 206
        $this->assertSame([416, 'bytes */20', '0', null], [$status, $contentRange, $length, $body]);
    }

    public function testInvalidOrMultipleRangesSendTheWholeFile(): void {
        foreach ([null, 'bytes=a-b', 'bytes=0-1,5-6', 'items=0-1', 'bytes=9-3'] as $range) {
            $this->assertSame([200, null, '20', '0123456789abcdefghij'], $this->download($range), (string)$range);
        }
    }

}
