<?php
/**
 * NATAPHP – an upload accepts a path outside uploads/tmp/ only for a file the record already has.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\FilesystemManager\FileStorage;
use Nata\Form\Form;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * An `id` in the posted file was enough to skip the uploads/tmp/ check, so a user
 * could attach to the record any file of the store (another user's) or, with an
 * absolute path, any file of the server.
 */
class UploadPathTest extends TestCase {

    private static string $_root;

    public static function setUpBeforeClass(): void {
        self::$_root = str_replace('\\', '/', TMP) . 'upload-path-' . uniqid() . '/';
        foreach (['uploads/tmp/new.txt', 'uploads/mine.txt', 'uploads/other-user.txt', 'public/tenants/1/news/x.txt', 'public/uploads/tmp/new.txt'] as $file) {
            if (!is_dir(dirname(self::$_root . $file))) {
                mkdir(dirname(self::$_root . $file), 0777, true);
            }
            file_put_contents(self::$_root . $file, "hello\n");
        }
    }

    protected function setUp(): void {
        Configure::write('Filesystem.storage', ['defaultStore' => 'local', 'stores' => [
            'local' => ['adapter' => 'local', 'root' => self::$_root],
            'public' => ['adapter' => 'local', 'root' => self::$_root . 'public/'],
        ]]);
        // FileStorage keeps the stores of an earlier configuration
        foreach (['_config', '_stores'] as $property) {
            (new ReflectionProperty(FileStorage::class, $property))->setValue(null, null);
        }
    }

    private function _error(array $posted, ?array $saved = null, array $config = []): ?string {
        return $this->_form($posted, $saved, $config)['error'];
    }

    private function _form(array $posted, ?array $saved = null, array $config = []): array {
        $form = new Form(['form' => 'test', 'data' => $saved === null ? null : ['doc' => $saved], 'submittedData' => ['doc' => $posted]]);
        $form->elements()->loadAll([$config + ['type' => 'upload', 'name' => 'doc', 'label' => 'Doc', 'accept' => '*', 'store' => 'local']]);
        $element = $form->elements()->get('doc');
        $valid = $form->isValid();

        return ['error' => $valid ? null : (string)$element->error(), 'value' => $element->data()->request()];
    }

    public function testNewUploadIsAccepted(): void {
        $this->assertNull($this->_error(['path' => 'uploads/tmp/new.txt', 'store' => 'local', 'name' => 'new.txt']));
    }

    public function testFileOfTheRecordIsAccepted(): void {
        $saved = ['id' => 1, 'path' => 'uploads/mine.txt', 'store' => 'local', 'name' => 'mine.txt'];

        $this->assertNull($this->_error($saved, $saved));
    }

    public function testOtherFileWithAnIdIsRejected(): void {
        $saved = ['id' => 1, 'path' => 'uploads/mine.txt', 'store' => 'local', 'name' => 'mine.txt'];

        $this->assertSame('Invalid file path.', $this->_error(['id' => 1, 'path' => 'uploads/other-user.txt', 'store' => 'local', 'name' => 'o.txt'], $saved));
        $this->assertSame('Invalid file path.', $this->_error(['id' => 1, 'path' => 'uploads/other-user.txt', 'store' => 'local', 'name' => 'o.txt']));
    }

    /**
     * NATAPHP-28: a file of the record saved in another store than the element's (moved there
     * after the upload) is accepted in the store it was saved in, as it was saved.
     */
    public function testFileOfTheRecordInAnotherStoreIsAccepted(): void {
        $saved = ['id' => 1, 'path' => 'tenants/1/news/x.txt', 'store' => 'public', 'name' => 'x.txt'];

        foreach ([true, false] as $import) {
            $result = $this->_form($saved, $saved, ['importToRepositoryOnSubmittion' => $import]);
            $this->assertNull($result['error']);
            $this->assertSame('tenants/1/news/x.txt', $result['value']['path']);
            $this->assertSame('public', $result['value']['store']);
        }
    }

    public function testFileOfTheRecordMustBePostedWithItsOwnStore(): void {
        $saved = ['id' => 1, 'path' => 'uploads/mine.txt', 'store' => 'local', 'name' => 'mine.txt'];

        $this->assertSame('Store mismatch for uploaded file.', $this->_error(['store' => 'public'] + $saved, $saved));
    }

    public function testFileOfTheRecordWithoutAStoreIsInTheElementsStore(): void {
        $saved = ['id' => 1, 'path' => 'uploads/mine.txt', 'name' => 'mine.txt'];

        $this->assertNull($this->_error(['store' => 'local'] + $saved, $saved));
        $this->assertSame('Store mismatch for uploaded file.', $this->_error(['store' => 'public'] + $saved, $saved));
    }

    public function testNewUploadMustBeInTheElementsStore(): void {
        $saved = ['id' => 1, 'path' => 'tenants/1/news/x.txt', 'store' => 'public', 'name' => 'x.txt'];

        $this->assertSame('Store mismatch for uploaded file.', $this->_error(['path' => 'uploads/tmp/new.txt', 'store' => 'public', 'name' => 'new.txt'], $saved));
    }

    public function testAbsolutePathIsRejected(): void {
        $absolute = self::$_root . 'uploads/mine.txt';
        $saved = ['id' => 1, 'path' => $absolute, 'store' => 'local', 'name' => 'mine.txt'];

        $this->assertSame('Invalid file path.', $this->_error($saved, $saved));
        $this->assertSame('Invalid file path.', $this->_error(['id' => 1, 'path' => '/etc/passwd', 'store' => 'local', 'name' => 'p']));
    }

}
