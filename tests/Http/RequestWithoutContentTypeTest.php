<?php
/**
 * A POST, PUT, PATCH or DELETE with no body has no Content-Type: the request
 * passed env('CONTENT_TYPE') (null) to strpos(), which is deprecated since
 * PHP 8.1 ("Passing null to parameter #1 ($haystack)").
 */

namespace Nata\Test\Http;

use Nata\Core\Configure;
use Nata\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RequestWithoutContentTypeTest extends TestCase {

    private array $_server;

    protected function setUp(): void {
        $this->_server = $_SERVER;
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
    }

    protected function tearDown(): void {
        $_SERVER = $this->_server;
        $_POST = [];
    }

    public static function methods(): array {
        return [['POST'], ['PUT'], ['PATCH'], ['DELETE']];
    }

    #[DataProvider('methods')]
    public function testNoContentTypeRaisesNothing(string $method): void {
        $_SERVER['REQUEST_METHOD'] = $method;
        unset($_SERVER['CONTENT_TYPE'], $_SERVER['HTTP_CONTENT_TYPE']);
        $_POST = [];

        $errors = [];
        set_error_handler(function (int $code, string $message) use (&$errors) {
            $errors[] = $message;
            return true;
        });
        try {
            $request = new Request('/items');
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $errors);
        $this->assertSame([], (array)$request->data());
    }

}
