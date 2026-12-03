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
        foreach (['uploads/tmp/new.txt', 'uploads/mine.txt', 'uploads/other-user.txt'] as $file) {
            if (!is_dir(dirname(self::$_root . $file))) {
                mkdir(dirname(self::$_root . $file), 0777, true);
            }
            file_put_contents(self::$_root . $file, "hello\n");
        }
    }

    protected function setUp(): void {
        Configure::write('Filesystem.storage', ['defaultStore' => 'local', 'stores' => ['local' => ['adapter' => 'local', 'root' => self::$_root]]]);
        // FileStorage keeps the stores of an earlier configuration
        foreach (['_config', '_stores'] as $property) {
            (new ReflectionProperty(FileStorage::class, $property))->setValue(null, null);
        }
    }

    private function _error(array $posted, ?array $saved = null): ?string {
        $form = new Form(['form' => 'test', 'data' => $saved === null ? null : ['doc' => $saved], 'submittedData' => ['doc' => $posted]]);
        $form->elements()->loadAll([['type' => 'upload', 'name' => 'doc', 'label' => 'Doc', 'accept' => '*', 'store' => 'local']]);
        $element = $form->elements()->get('doc');

        return $form->isValid() ? null : (string)$element->error();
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

    public function testAbsolutePathIsRejected(): void {
        $absolute = self::$_root . 'uploads/mine.txt';
        $saved = ['id' => 1, 'path' => $absolute, 'store' => 'local', 'name' => 'mine.txt'];

        $this->assertSame('Invalid file path.', $this->_error($saved, $saved));
        $this->assertSame('Invalid file path.', $this->_error(['id' => 1, 'path' => '/etc/passwd', 'store' => 'local', 'name' => 'p']));
    }

}
