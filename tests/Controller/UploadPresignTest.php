<?php
/**
 * NATAPHP-16 – the presign endpoint asked $this->Auth, so an app without the
 * Auth component could not use it (fatal error). It now asks a callable in
 * Filesystem.presign.authorize, or Auth when loaded, and refuses otherwise.
 * It loaded the Csrf component inside the action, too late to check anything:
 * without the CsrfProtection middleware it now checks the token itself.
 */

namespace Nata\Test\Controller;

use Nata\Controller\Upload;
use InvalidCsrfTokenException;
use Nata\Core\Configure;
use Nata\FilesystemManager\Exception\RelativePathBuilderException;
use Nata\Http\Request;
use Nata\Http\Response;
use PHPUnit\Framework\TestCase;

class UploadPresignTest extends TestCase {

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
        Configure::delete('Filesystem.presign');
    }

    private function _presign(string $token = 'abc'): array {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['_csrfToken' => $token];
        $_COOKIE = ['csrfToken' => 'abc'];
        $request = new Request('/upload/presigned_form_upload_url');
        $request->params = ['controller' => 'Upload', 'action' => 'presignedFormUploadUrl', 'plugin' => null, 'pass' => []];
        $controller = new Upload($request, new Response());

        return json_decode((string)$controller->presignedFormUploadUrl()->body(), true);
    }

    public function testAForgedRequestIsRejected(): void {
        Configure::write('Filesystem.presign.authorize', fn () => true);

        $this->expectException(InvalidCsrfTokenException::class);
        $this->_presign('forged');
    }

    public function testWithoutAuthTheUploadIsRefused(): void {
        $this->assertSame(['error' => 'Unauthorized'], $this->_presign());
    }

    public function testTheAppDecidesWithACallable(): void {
        $seen = null;
        Configure::write('Filesystem.presign.authorize', fn () => false);
        $this->assertSame(['error' => 'Unauthorized'], $this->_presign());

        // Authorized: it goes on to build the path, which fails without data
        Configure::write('Filesystem.presign.authorize', function ($controller) use (&$seen) {
            $seen = $controller;
            return true;
        });
        try {
            $this->_presign();
            $this->fail('The path was built without data');
        } catch (RelativePathBuilderException $exception) {
            $this->assertInstanceOf(Upload::class, $seen);
        }
    }

}
