<?php
/**
 * The upload field puts its token (its rules, for this browser) in
 * data-upload-token; the presign endpoint gives URLs only within them.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Event\Event;
use Nata\FilesystemManager\FileStorage;
use Nata\FilesystemManager\UploadToken;
use Nata\Form\Element\Upload;
use Nata\Form\Form;
use Nata\Http\Request;
use Nata\Routing\Router;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class UploadTokenFieldTest extends TestCase {

    private $_salt;

    protected function setUp(): void {
        $this->_salt = Configure::read('Security.salt');
        Configure::write('Security.salt', 'a-test-salt-that-is-long-enough-0123456789');
        Configure::write('Filesystem.storage', ['defaultStore' => 'r2', 'stores' => ['r2' => ['adapter' => 'CloudflareR2']]]);
        foreach (['_config', '_stores'] as $property) {
            (new ReflectionProperty(FileStorage::class, $property))->setValue(null, null);
        }
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        $request = new Request('/profile');
        $request->params['_csrfToken'] = 'browser-1';
        Router::setRequest($request);
    }

    protected function tearDown(): void {
        Router::popRequest();
        Configure::write('Security.salt', $this->_salt);
        Configure::delete('Filesystem.storage');
    }

    private function _field(array $options = []): Upload {
        $form = new Form(['form' => 'Profile']);
        $form->elements()->loadAll([$options + ['type' => 'upload', 'name' => 'photo', 'label' => 'Photo', 'accept' => 'jpg,image/png', 'maxSize' => '2MB', 'max' => 3]]);
        $element = $form->elements()->get('photo');
        $element->beforeRender(new Event('Form.beforeRender', $element));

        return $element;
    }

    public function testTheTokenCarriesTheFieldRules(): void {
        $token = (string)($this->_field()->attributes()->get('data')['upload-token'] ?? '');

        $rules = UploadToken::verify($token, 'browser-1')['rules'];

        $this->assertSame('photo', $rules['field']);
        $this->assertSame('r2', $rules['store']);
        $this->assertSame(['jpg', 'image/png'], $rules['accept']);
        $this->assertSame(2 * 1024 * 1024, $rules['maxSize']);
        $this->assertSame(3, $rules['max']);
    }

    public function testTheTokenIsForThisBrowserOnly(): void {
        $token = (string)($this->_field()->attributes()->get('data')['upload-token'] ?? '');

        $this->expectException(\Nata\FilesystemManager\Exception\UploadTokenException::class);
        UploadToken::verify($token, 'browser-2');
    }

    public function testADisabledFieldHasNoToken(): void {
        $data = $this->_field(['disabled' => true])->attributes()->get('data');
        $this->assertArrayHasKey('store', $data);
        $this->assertEmpty($data['upload-token'] ?? null);
    }

}
