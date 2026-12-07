<?php
/**
 * A request without Accept-Language (bots, cron, CLI): acceptLanguage() passed
 * the missing header (null) to preg_split(), which is deprecated since PHP 8.1
 * ("Passing null to parameter #2 ($subject)").
 */

namespace Nata\Test\Http;

use Nata\Core\Configure;
use Nata\Http\Request;
use PHPUnit\Framework\TestCase;

class RequestWithoutAcceptLanguageTest extends TestCase {

    private array $_server;

    protected function setUp(): void {
        $this->_server = $_SERVER;
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
    }

    protected function tearDown(): void {
        $_SERVER = $this->_server;
    }

    public function testNoAcceptLanguageRaisesNothing(): void {
        unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
        $request = new Request('/items');

        $errors = [];
        set_error_handler(function (int $code, string $message) use (&$errors) {
            $errors[] = $message;
            return true;
        });
        try {
            $accepts = $request->acceptLanguage();
            $acceptsPt = $request->acceptLanguage('pt-pt');
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $errors);
        $this->assertSame([''], $accepts);
        $this->assertFalse($acceptsPt);
    }

    public function testAcceptLanguageIsRead(): void {
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'pt_PT,en;q=0.8';
        $request = new Request('/items');

        $this->assertTrue($request->acceptLanguage('pt-pt'));
        $this->assertTrue($request->acceptLanguage('en'));
    }

}
