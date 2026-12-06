<?php
/**
 * NATAPHP-16 – the presign endpoint asked $this->Auth, so an app without the
 * Auth component could not use it (fatal error). It now asks a callable in
 * Filesystem.presign.authorize, or Auth when loaded, and refuses otherwise.
 * It loaded the Csrf component inside the action, too late to check anything:
 * without the CsrfProtection middleware it now checks the token itself.
 */

namespace Nata\Test\Controller;

use Nata\Cache\Cache;
use Nata\Controller\Upload;
use InvalidCsrfTokenException;
use Nata\Core\Configure;
use Nata\FilesystemManager\Exception\RelativePathBuilderException;
use Nata\FilesystemManager\FileStorage;
use Nata\FilesystemManager\FileStorage\Adapter;
use Nata\FilesystemManager\UploadToken;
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

    // --- The upload field's token (2.1): the form decides, and its rules come with it

    private const SHA256 = 'aaaaabbbbbcccccdddddeeeeefffff0000011111222223333344444555556666';

    private function _withFakeStore(): FakePresignStore {
        Configure::write('Security.salt', 'a-test-salt-that-is-long-enough-0123456789');
        Cache::config('__nata_upload_tokens__', ['engine' => 'File', 'path' => sys_get_temp_dir() . DIRECTORY_SEPARATOR, 'prefix' => 'nata_test_upload_' . uniqid() . '_', 'duration' => '+1 hour']);
        $store = new FakePresignStore('fake');
        $stores = new \ReflectionProperty(FileStorage::class, '_stores');
        $stores->setValue(null, ['fake' => $store] + (array)$stores->getValue());
        return $store;
    }

    private function _token(array $rules = [], string $binding = 'abc'): string {
        return UploadToken::issue($rules + ['form' => 'Profile', 'field' => 'photo', 'store' => 'fake', 'accept' => ['jpg'], 'refuse' => null, 'maxSize' => 1000, 'max' => 1], $binding);
    }

    private function _presignFile(array $data): array {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = $data + ['_csrfToken' => 'abc', 'mime' => 'image/jpeg', 'extension' => '.jpg', 'size' => 500, 'sha256' => self::SHA256, 'store' => 'local'];
        $_COOKIE = ['csrfToken' => 'abc'];
        $request = new Request('/upload/presigned_form_upload_url');
        $request->params = ['controller' => 'Upload', 'action' => 'presignedFormUploadUrl', 'plugin' => null, 'pass' => []];
        $controller = new Upload($request, new Response());
        $response = $controller->presignedFormUploadUrl();

        return ['status' => $response->statusCode(), 'body' => json_decode((string)$response->body(), true)];
    }

    public function testATokenGivesAUrlForItsStoreWithoutAuth(): void {
        $store = $this->_withFakeStore();

        $result = $this->_presignFile(['token' => $this->_token()]);

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['body']['success']);
        // The store is the token's, not the one the request asked for ('local')
        $this->assertSame('fake', $result['body']['store']);
        $this->assertSame('uploads/tmp/image/aaaaa/' . self::SHA256 . '.jpg', $result['body']['path']);
        $this->assertSame(['uploads/tmp/image/aaaaa/' . self::SHA256 . '.jpg', 'image/jpeg', '+10 minutes'], $store->calls[0]);
    }

    public function testATokenFromAnotherBrowserIsRefused(): void {
        $this->_withFakeStore();

        $result = $this->_presignFile(['token' => $this->_token([], 'another-browser')]);

        $this->assertSame(403, $result['status']);
        $this->assertArrayHasKey('error', $result['body']);
    }

    public function testTheFileMustFitTheField(): void {
        $store = $this->_withFakeStore();

        $tooBig = $this->_presignFile(['token' => $this->_token(), 'size' => 1001]);
        $this->assertSame(422, $tooBig['status']);

        $otherType = $this->_presignFile(['token' => $this->_token(), 'mime' => 'application/x-php', 'extension' => '.php']);
        $this->assertSame(422, $otherType['status']);

        $badHash = $this->_presignFile(['token' => $this->_token(), 'sha256' => '../../etc/passwd']);
        $this->assertSame(400, $badHash['status']);

        $this->assertSame([], $store->calls);
    }

    public function testATokenGivesAFewUrlsPerFile(): void {
        $this->_withFakeStore();
        Configure::write('Filesystem.uploadToken.presignsPerFile', 2);
        $token = $this->_token(['max' => 1]);

        $this->assertSame(200, $this->_presignFile(['token' => $token])['status']);
        $this->assertSame(200, $this->_presignFile(['token' => $token])['status']);
        $this->assertSame(429, $this->_presignFile(['token' => $token])['status']);
        // Another field's token is counted apart
        $this->assertSame(200, $this->_presignFile(['token' => $this->_token(['max' => 1])])['status']);
        Configure::delete('Filesystem.uploadToken');
    }

    public function testAStoreErrorIsReportedToTheBrowser(): void {
        $this->_withFakeStore();
        $result = $this->_presignFile(['token' => $this->_token(['store' => 'nopresign'])]);
        $this->assertSame(503, $result['status']);
    }

}

/**
 * A store that records the presigned URLs it is asked for.
 */
class FakePresignStore extends Adapter {

    public array $calls = [];

    public function presignedFormUploadUrl(string $key, string $mimeType, array $options = []): string {
        $this->calls[] = [$key, $mimeType, $options['expires'] ?? null];
        return 'https://store.test/' . $key . '?signed';
    }

    public function get(string $path, array $options = []): ?string { return null; }
    public function put(string $path, string $contents, array $options = []): ?string { return null; }
    public function delete(string $path): bool { return false; }
    public function path(string $fullPath): string { return $fullPath; }
    public function url(string $path): ?string { return null; }
    public function exists(string $path): bool { return false; }
    public function freeSpace(): ?int { return null; }

}
