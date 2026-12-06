<?php
/**
 * NATAPHP-20 – an error set on an element after isValid() (by the
 * controller, from the model) did not reach the form's JSON: each element
 * was photographed while validating, and the form stayed valid.
 */

namespace Nata\Test\Form;

use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Http\Request;
use PHPUnit\Framework\TestCase;

class LateErrorTest extends TestCase {

    protected function setUp(): void {
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
    }

    private function _form(): Form {
        $form = new Form(['form' => 'signup', 'submittedData' => ['email' => 'a@b.c', 'name' => 'Ana']]);
        // toArray() reads the referer URL from the session
        $form->request(new class('/signup') extends Request {
            public function getSession() {
                return new class {
                    public function read($key) { return null; }
                    public function write($key, $value) {}
                };
            }
        });
        $form->elements()->loadAll([
            ['type' => 'text', 'name' => 'email', 'label' => 'Email'],
            ['type' => 'text', 'name' => 'name', 'label' => 'Name'],
        ]);
        $this->assertTrue($form->isValid());

        return $form;
    }

    /**
     * An element in the JSON (keyed by its id).
     */
    private static function _element(Form $form, array $json, string $name): array {
        return $json['elements'][$form->elements()->get($name)->attributes()->id()];
    }

    public function testAnErrorSetAfterTheValidationReachesTheJson(): void {
        $form = $this->_form();
        $form->elements()->get('email')->error('This email is taken.');

        $json = $form->toArray();
        $this->assertFalse($json['isValid']);
        $this->assertSame('This email is taken.', self::_element($form, $json, 'email')['error']);
        $this->assertFalse(self::_element($form, $json, 'email')['isValid']);
        $this->assertNull(self::_element($form, $json, 'name')['error']);
    }

    public function testInvalidate(): void {
        $form = $this->_form();

        $this->assertSame($form, $form->invalidate('email', 'This email is taken.'));
        $this->assertFalse($form->isValid());
        $this->assertSame('This email is taken.', self::_element($form, $form->toArray(), 'email')['error']);

        $this->expectException(InvalidArgumentException::class);
        $form->invalidate('missing', 'x');
    }

    public function testWithoutLateErrorsNothingChanges(): void {
        $form = $this->_form();
        $json = $form->toArray();

        $this->assertTrue($json['isValid']);
        $this->assertNull(self::_element($form, $json, 'email')['error']);
    }

}
