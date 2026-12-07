<?php
/**
 * NATAPHP – presigned uploads to a Local store: the browser PUTs the raw file
 * to a signed address of the application, as it does to S3 or R2.
 */

namespace Nata\Test\FilesystemManager;

use Nata\Controller\Upload;
use Nata\Core\Configure;
use Nata\FilesystemManager\Exception\FileStorageException;
use Nata\FilesystemManager\FileStorage;
use Nata\FilesystemManager\FileStorage\Adapter\Local;
use Nata\Http\Middleware\CsrfProtection;
use Nata\Http\Request;
use Nata\Http\Response;
use PHPUnit\Framework\TestCase;

class LocalPresignedUploadTest extends TestCase {

    private const KEY = 'uploads/tmp/image/aaaaa/aaaaabbbbb.jpg';

    private string $_root;

    private array $_server = [];

    private array $_stores = [];

    protected function setUp(): void {
        $this->_server = $_SERVER;
        $this->_root = str_replace('\\', '/', TMP . 'local-presign-' . bin2hex(random_bytes(4)));
        Configure::write('Security.salt', 'a-test-salt-that-is-long-enough-0123456789');
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8', 'fullBaseUrl' => 'https://app.test']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);

        $stores = new \ReflectionProperty(FileStorage::class, '_stores');
        $this->_stores = (array)$stores->getValue();
        $stores->setValue(null, ['disk' => new Local('disk', ['root' => $this->_root])] + $this->_stores);
    }

    protected function tearDown(): void {
        $_SERVER = $this->_server;
        (new \ReflectionProperty(FileStorage::class, '_stores'))->setValue(null, $this->_stores);
        if (is_dir($this->_root)) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->_root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($files as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
            rmdir($this->_root);
        }
    }

    /**
     * The query of a presigned URL.
     */
    private function _query(array $options = []): array {
        $url = FileStorage::presignedFormUploadUrl(self::KEY, 'disk', 'image/jpeg', $options);
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        return $query;
    }

    /**
     * Sends a PUT to the Upload controller.
     */
    private function _put(array $query, string $body, string $method = 'PUT'): Response {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['CONTENT_LENGTH'] = (string)strlen($body);
        $_SERVER['QUERY_STRING'] = http_build_query($query);
        $request = new Request('/upload/presigned-put?' . http_build_query($query));
        (new \ReflectionProperty(Request::class, '_query'))->setValue($request, $query);
        (new \ReflectionProperty(Request::class, '_input'))->setValue($request, $body);
        $request->params = ['controller' => 'Upload', 'action' => 'presignedPut', 'plugin' => null, 'pass' => []];

        return (new Upload($request, new Response()))->presignedPut();
    }

    public function testTheUrlIsAnAddressOfTheApplication(): void {
        $url = FileStorage::presignedFormUploadUrl(self::KEY, 'disk', 'image/jpeg');

        $this->assertStringContainsString('/upload/presigned-put?', $url);
        $query = $this->_query();
        $this->assertSame('disk', $query['store']);
        $this->assertSame(self::KEY, $query['key']);
        $this->assertSame('image/jpeg', $query['mime']);
        $this->assertNotEmpty($query['signature']);
        $this->assertSame(self::KEY, Local::verifyUploadParams($query)['key']);
    }

    public function testAChangedQueryIsRefused(): void {
        foreach (['key' => 'uploads/other.php', 'store' => 'other', 'mime' => 'text/html', 'expires' => (string)(time() + 99999), 'maxSize' => '999999999'] as $name => $value) {
            $query = $this->_query(['maxSize' => 10]);
            $query[$name] = $value;
            try {
                Local::verifyUploadParams($query);
                $this->fail(sprintf('A changed "%s" was accepted.', $name));
            } catch (FileStorageException $exception) {
                $this->assertSame('Invalid upload URL.', $exception->getMessage());
            }
        }

        // Dropping the size limit is a change too
        $query = $this->_query(['maxSize' => 10]);
        unset($query['maxSize']);
        $this->expectException(FileStorageException::class);
        Local::verifyUploadParams($query);
    }

    public function testAnExpiredUrlIsRefused(): void {
        $query = $this->_query(['expires' => time() - 1]);

        $this->expectExceptionMessage('The upload URL has expired.');
        Local::verifyUploadParams($query);
    }

    public function testAKeyOutsideTheStoreIsNotSigned(): void {
        $this->expectException(FileStorageException::class);
        FileStorage::presignedFormUploadUrl('../../etc/passwd', 'disk', 'text/plain');
    }

    public function testWithoutSaltNothingIsSigned(): void {
        Configure::write('Security.salt', '');

        $this->expectException(FileStorageException::class);
        FileStorage::presignedFormUploadUrl(self::KEY, 'disk', 'image/jpeg');
    }

    public function testThePutStoresTheFile(): void {
        $response = $this->_put($this->_query(['maxSize' => 100]), 'jpeg bytes');

        $this->assertSame(200, $response->statusCode());
        $this->assertSame('"' . md5('jpeg bytes') . '"', $response->header()['ETag']);
        $this->assertSame('jpeg bytes', FileStorage::store('disk')->read(self::KEY));

        // A second PUT to the same URL replaces it, as in S3
        $this->_put($this->_query(), 'other bytes');
        $this->assertSame('other bytes', FileStorage::store('disk')->read(self::KEY));
    }

    public function testAForgedPutIsRefused(): void {
        $query = $this->_query();
        $query['key'] = 'uploads/evil.php';

        $this->assertSame(403, $this->_put($query, '<?php')->statusCode());
        $this->assertFalse(FileStorage::store('disk')->exists('uploads/evil.php'));
    }

    public function testATooBigPutIsRefused(): void {
        $this->assertSame(413, $this->_put($this->_query(['maxSize' => 3]), 'four')->statusCode());
        $this->assertFalse(FileStorage::store('disk')->exists(self::KEY));
    }

    public function testOnlyPutIsTaken(): void {
        $this->assertSame(405, $this->_put($this->_query(), 'x', 'POST')->statusCode());
    }

    public function testCsrfProtectionSkipsOnlyTheSignedPut(): void {
        $_SERVER['REQUEST_METHOD'] = 'PUT';
        $request = new Request('/upload/presigned-put');
        (new \ReflectionProperty(Request::class, '_query'))->setValue($request, ['signature' => 'x']);
        $request->params = ['controller' => 'upload', 'action' => 'presigned-put', 'plugin' => null];
        $this->assertTrue(CsrfProtection::isSignedUpload($request));

        $request->params['action'] = 'presignedFormUploadUrl';
        $this->assertFalse(CsrfProtection::isSignedUpload($request));

        $request->params['action'] = 'presignedPut';
        $request->params['plugin'] = 'Other';
        $this->assertFalse(CsrfProtection::isSignedUpload($request));

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $request->params['plugin'] = null;
        $this->assertFalse(CsrfProtection::isSignedUpload($request));
    }

}
