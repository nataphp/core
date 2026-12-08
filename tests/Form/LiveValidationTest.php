<?php
/**
 * NataPHP 3.0 – live validation. The client posts the whole form with
 * `_validate_field=<name>`; the action runs as on a submit, isValid()
 * validates only that field and returns false (nothing is saved), and the
 * JSON has that element only.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\OptionRegistry;
use Nata\Form\Renderer;
use PHPUnit\Framework\TestCase;

class LiveValidationTest extends TestCase {

    private $_development;

    private $_valueAsKey;

    protected function setUp(): void {
        $this->_valueAsKey = OptionRegistry::valueAsKey();
        OptionRegistry::valueAsKey(true);
        $this->_development = Configure::read('development');
        Configure::write('development', true);
        Renderer::reset();
    }

    protected function tearDown(): void {
        OptionRegistry::valueAsKey($this->_valueAsKey);
        Configure::write('development', $this->_development);
        Renderer::reset();
    }

    private function _form(array $data, array $config = []): Form {
        $form = new Form($config + ['form' => 'post', 'submittedData' => $data, 'action' => '/post']);
        $form->elements()->loadAll([
            ['type' => 'text', 'name' => 'title', 'label' => 'Title', 'required' => true],
            ['type' => 'email', 'name' => 'email', 'label' => 'Email', 'required' => true],
        ]);
        return $form;
    }

    public function testOnlyTheFieldIsValidatedAndTheFormIsNeverValid(): void {
        $form = $this->_form(['title' => '', 'email' => 'a@b.pt'])->validateField('post[email]');

        $this->assertFalse($form->isValid());
        $json = $form->toArray();

        $this->assertSame('post[email]', $json['validateField']);
        $this->assertFalse($json['isValid']);
        $this->assertSame(['post-email'], array_keys($json['elements']));
        $this->assertTrue($json['elements']['post-email']['isValid']);
        // title is empty and required, but was not validated
        $this->assertFalse($form->elements()->get('title')->hasError());
    }

    public function testTheFieldsError(): void {
        $form = $this->_form(['title' => 'x', 'email' => 'not an email'])->validateField('email');

        $form->isValid();
        $element = $form->toArray()['elements']['post-email'];

        $this->assertFalse($element['isValid']);
        $this->assertNotEmpty($element['error']);
    }

    public function testAnErrorFromTheAppAfterValidation(): void {
        // A rule with the database, in the form's afterValidation
        $form = new class(['form' => 'post', 'submittedData' => ['email' => 'a@b.pt'], 'action' => '/post']) extends Form {
            public function afterValidation($event, $valid) {
                $this->invalidate('email', 'Already registered');
            }
        };
        $form->elements()->loadAll([['type' => 'email', 'name' => 'email', 'label' => 'Email']]);
        $form->validateField('post[email]');

        $form->isValid();

        $this->assertSame('Already registered', $form->toArray()['elements']['post-email']['error']);
    }

    public function testAnUnknownFieldAnswersNoElement(): void {
        $form = $this->_form(['title' => 'x'])->validateField('post[nope]');

        $this->assertFalse($form->isValid());
        $this->assertSame([], $form->toArray()['elements']);
    }

    public function testATranslationOrListNameFindsItsElement(): void {
        $form = $this->_form(['title' => ['pt' => 'x']])->validateField('post[title][pt]');
        $form->isValid();
        $this->assertSame(['post-title'], array_keys($form->toArray()['elements']));

        $form = $this->_form(['title' => 'x'])->validateField('post[title][]');
        $form->isValid();
        $this->assertSame(['post-title'], array_keys($form->toArray()['elements']));
    }

    public function testAGroupRowField(): void {
        $form = new Form(['form' => 'post', 'submittedData' => ['items' => [['qty' => '']]], 'action' => '/post']);
        $form->addGroup('items', ['elements' => [['type' => 'text', 'name' => 'qty', 'label' => 'Qty', 'required' => true]]]);
        $form->validateField('post[items][0][qty]');

        $form->isValid();
        $elements = $form->toArray()['elements'];

        $this->assertSame(['post-items-0-qty'], array_keys($elements));
        $this->assertFalse($elements['post-items-0-qty']['isValid']);
    }

    public function testANormalSubmitIsUnchanged(): void {
        $form = $this->_form(['title' => 'x', 'email' => 'a@b.pt']);

        $this->assertNull($form->validateField());
        $this->assertTrue($form->isValid());
    }

    public function testTheFieldComesFromTheRequest(): void {
        $requests = new \ReflectionProperty(\Nata\Routing\Router::class, '_requests');
        $requests->setAccessible(true);
        $saved = $requests->getValue();
        $server = $_SERVER;
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
        try {
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = ['post' => ['title' => '', 'email' => 'x'], '_validate_field' => 'post[email]'];
            $requests->setValue(null, [new \Nata\Http\Request('/post')]);

            $form = new Form(['form' => 'post', 'action' => '/post']);
            $form->elements()->loadAll([
                ['type' => 'text', 'name' => 'title', 'required' => true],
                ['type' => 'email', 'name' => 'email', 'required' => true],
            ]);

            $this->assertSame('post[email]', $form->validateField());
            $this->assertFalse($form->isValid());
            $this->assertFalse($form->elements()->get('title')->hasError());
            $this->assertTrue($form->elements()->get('email')->hasError());
        } finally {
            $requests->setValue(null, $saved);
            $_SERVER = $server;
            $_POST = [];
        }
    }

    public function testTheAttributes(): void {
        Configure::write('Form.theme', 'daisyui');
        $form = new Form(['form' => 'post', 'submittedData' => [], 'action' => '/post', 'liveValidate' => true]);
        $form->elements()->loadAll([
            ['type' => 'text', 'name' => 'title'],
            ['type' => 'text', 'name' => 'note', 'liveValidate' => false],
            ['type' => 'select', 'name' => 'status', 'liveValidate' => true, 'options' => [1 => 'A']],
        ]);

        $this->assertSame(1, $form->attributes()->get('data')['live-validate'] ?? null);
        $this->assertStringNotContainsString('data-live-validate', $form->elements()->get('title')->control());
        $this->assertStringContainsString('data-live-validate="false"', $form->elements()->get('note')->control());
        $this->assertStringContainsString('data-live-validate="true"', $form->elements()->get('status')->control());
    }

}
