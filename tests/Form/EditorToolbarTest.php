<?php
/**
 * The editor element's toolbar configuration (data-editor-toolbar) and the
 * images uploaded with its 'image' button.
 */

namespace Nata\Test\Form;

use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\Event\Event;
use Nata\FilesystemManager\FileStorage;
use Nata\FilesystemManager\UploadToken;
use Nata\Form\Element\Editor;
use Nata\Form\Form;
use Nata\Http\Request;
use Nata\Routing\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class EditorToolbarTest extends TestCase {

    private const TOOLBAR = [
        'headings' => [2 => 'Título', 3 => 'Subtítulo'],
        'buttons' => ['bold', 'italic', '|', 'link', 'bullet', 'ordered', 'blockquote', 'image'],
    ];

    private string $_root;

    private $_salt;

    protected function setUp(): void {
        $this->_salt = Configure::read('Security.salt');
        Configure::write('Security.salt', 'a-test-salt-that-is-long-enough-0123456789');
        $this->_root = str_replace('\\', '/', TMP) . 'editor-images-' . uniqid() . '/';
        mkdir($this->_root . 'uploads/tmp/image/abcde', 0777, true);
        mkdir($this->_root . 'uploads/tmp/text/abcde', 0777, true);
        Configure::write('Filesystem.storage', ['defaultStore' => 'local', 'stores' => [
            'local' => ['adapter' => 'local', 'root' => $this->_root, 'endpoint' => 'https://junta.test'],
            'other' => ['adapter' => 'local', 'root' => $this->_root],
        ]]);
        foreach (['_config', '_stores'] as $property) {
            (new ReflectionProperty(FileStorage::class, $property))->setValue(null, null);
        }
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        $request = new Request('/noticias/add');
        $request->params['_csrfToken'] = 'browser-1';
        Router::setRequest($request);
    }

    protected function tearDown(): void {
        Router::popRequest();
        Configure::write('Security.salt', $this->_salt);
        Configure::delete('Filesystem.storage');
        $this->_removeDir($this->_root);
    }

    private function _removeDir(string $dir): void {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            is_dir($dir . $item) ? $this->_removeDir($dir . $item . '/') : unlink($dir . $item);
        }
        rmdir($dir);
    }

    /** A PNG in uploads/tmp/ of the local store. */
    private function _png(string $name = 'f00.png', int $size = 4): string {
        $image = imagecreatetruecolor($size, $size);
        ob_start();
        imagepng($image);
        file_put_contents($this->_root . 'uploads/tmp/image/abcde/' . $name, ob_get_clean());

        return 'uploads/tmp/image/abcde/' . $name;
    }

    private function _form(array $options = [], ?string $posted = null): Form {
        $form = new Form(['form' => 'Noticias'] + ($posted === null ? [] : ['submittedData' => ['body' => $posted]]));
        $form->elements()->loadAll([$options + ['type' => 'editor', 'name' => 'body', 'label' => 'Texto', 'toolbar' => self::TOOLBAR]]);

        return $form;
    }

    private function _rendered(array $options = []): Editor {
        $element = $this->_form($options)->elements()->get('body');
        $element->beforeRender(new Event('Form.beforeRender', $element));

        return $element;
    }

    public function testWithoutToolbarTheEditorIsAsBefore(): void {
        $data = $this->_rendered(['toolbar' => null])->attributes()->get('data') ?? [];

        $this->assertArrayNotHasKey('editor-toolbar', $data);
        $this->assertArrayNotHasKey('upload-token', $data);
    }

    public function testTheToolbarGoesToTheBrowser(): void {
        $data = $this->_rendered()->attributes()->get('data');
        $config = json_decode($data['editor-toolbar'], true);

        $this->assertSame(self::TOOLBAR['buttons'], $config['buttons']);
        $this->assertSame(['2' => 'Título', '3' => 'Subtítulo'], $config['headings']);
        $this->assertStringContainsString('"Título"', $data['editor-toolbar']);
    }

    public function testTheImageButtonGetsAnUploadTokenWithItsRules(): void {
        $data = $this->_rendered(['image' => ['accept' => 'jpg,png', 'maxSize' => '2MB', 'max' => 5]])->attributes()->get('data');
        $rules = UploadToken::verify($data['upload-token'], 'browser-1')['rules'];

        $this->assertSame('body', $rules['field']);
        $this->assertSame('local', $rules['store']);
        $this->assertSame(['jpg', 'png'], $rules['accept']);
        $this->assertSame(2 * 1024 * 1024, $rules['maxSize']);
        $this->assertSame(5, $rules['max']);
        $this->assertSame('jpg,png', $data['upload-accept']);
    }

    public function testNoTokenWithoutTheImageButtonOrWhenDisabled(): void {
        $toolbar = ['buttons' => ['bold']];
        $this->assertArrayNotHasKey('upload-token', $this->_rendered(['toolbar' => $toolbar])->attributes()->get('data'));
        $this->assertArrayNotHasKey('upload-token', $this->_rendered(['disabled' => true])->attributes()->get('data'));
    }

    public function testUnknownButtonsAreErrors(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->_form(['toolbar' => ['buttons' => ['video']]]);
    }

    public function testHeadingLevelMustBeOneToSix(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->_form(['toolbar' => ['headings' => [7 => 'No']]]);
    }

    public function testUploadedImagesAreMovedAndGetTheirUrl(): void {
        $path = $this->_png();
        $posted = '<p>Olá</p><p><img src="blob:https://junta.test/1" alt="A praça &amp; o coreto" data-nata-path="' . $path . '" data-nata-store="local"></p>';
        $form = $this->_form([], $posted);

        $this->assertTrue($form->isValid(), (string)$form->elements()->get('body')->error());
        $html = $form->elements()->get('body')->data()->request();

        $this->assertSame('<p>Olá</p><p><img src="https://junta.test/uploads/image/abcde/f00.png" alt="A praça &amp; o coreto"></p>', $html);
        $this->assertFileExists($this->_root . 'uploads/image/abcde/f00.png');
        $this->assertFileDoesNotExist($this->_root . $path);
    }

    public function testTextWithoutUploadsIsUntouched(): void {
        $posted = '<p>Olá <img src="https://junta.test/uploads/image/abcde/old.png" alt=""></p>';
        $form = $this->_form([], $posted);

        $this->assertTrue($form->isValid());
        $this->assertSame($posted, $form->elements()->get('body')->data()->request());
    }

    #[DataProvider('invalidImages')]
    public function testInvalidImagesAreRejected(string $path, string $store, string $error): void {
        $this->_png();
        file_put_contents($this->_root . 'uploads/tmp/text/abcde/note.png', 'not an image');
        file_put_contents($this->_root . 'uploads/saved.png', 'x');
        $form = $this->_form([], '<p><img src="blob:x" data-nata-path="' . $path . '" data-nata-store="' . $store . '"></p>');

        $this->assertFalse($form->isValid());
        $this->assertSame($error, (string)$form->elements()->get('body')->error());
    }

    public static function invalidImages(): array {
        return [
            'outside uploads/tmp' => ['uploads/saved.png', 'local', 'Invalid file path.'],
            'path traversal' => ['uploads/tmp/../saved.png', 'local', 'Invalid file path.'],
            'other store' => ['uploads/tmp/image/abcde/f00.png', 'other', 'Store mismatch for uploaded file.'],
            'missing file' => ['uploads/tmp/image/abcde/gone.png', 'local', 'Uploaded file is no longer available.'],
            'not an image' => ['uploads/tmp/text/abcde/note.png', 'local', 'This type of file is not allowed.'],
        ];
    }

    public function testImageLimits(): void {
        $one = $this->_png('one.png');
        $two = $this->_png('two.png');
        $img = fn($path) => '<img src="blob:x" data-nata-path="' . $path . '" data-nata-store="local">';

        $form = $this->_form(['image' => ['max' => 1]], '<p>' . $img($one) . $img($two) . '</p>');
        $this->assertFalse($form->isValid());
        $this->assertSame('Too many images in the text (maximum: 1).', (string)$form->elements()->get('body')->error());

        $form = $this->_form(['image' => ['maxSize' => 10]], '<p>' . $img($one) . '</p>');
        $this->assertFalse($form->isValid());
        $this->assertSame('The file is too big.', (string)$form->elements()->get('body')->error());
    }

}
