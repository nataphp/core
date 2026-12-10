<?php
/**
 * The contract of Nata\Form\Form: what docs/form/form.md says a form does,
 * and what docs/proposals/form-api-review.md says it must do (3.2, and the
 * cases marked 4.0). A case that fails today is listed with its bug id
 * (Support\KnownIssues) and becomes a plain test when the bug is fixed.
 */

namespace Nata\Test\Form;

use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\Form\Element;
use Nata\Form\Form;
use Nata\Form\FormRegistry;
use Nata\Http\Request;
use Nata\ORM\Entity;
use Nata\Test\Form\Support\KnownIssues;
use PHPUnit\Framework\TestCase;

class ContractForm extends Form {

    public $afterValidation;

    public function afterValidation($event, $valid) {
        if ($this->afterValidation) {
            ($this->afterValidation)($this, $event, $valid);
        }
    }

}

class FormContractTest extends TestCase {

    use KnownIssues;

    protected function setUp(): void {
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
        FormRegistry::clear();
    }

    protected function tearDown(): void {
        FormRegistry::clear();
        $_FILES = [];
    }

/**
 * A form named f, with a request whose session is a stub.
 */
    private function _form(array $config = [], string $class = Form::class): Form {
        $form = new $class($config + ['form' => 'f', 'action' => '/t']);
        $form->request(self::_request());
        return $form;
    }

    private static function _request(): Request {
        return new class('/t', false) extends Request {
            public function getSession() {
                return new class {
                    public function read($key) { return null; }
                    public function write($key, $value) {}
                    public function delete($key) {}
                };
            }
        };
    }

    private static function _classes(Form $form): string {
        return implode(' ', (array)$form->attributes()->get('class'));
    }

    private static function _entity(array $properties = []): Entity {
        return new Entity($properties + ['id' => 1], ['markNew' => false]);
    }

    // ---------------------------------------------------------------
    // Building
    // ---------------------------------------------------------------

    public function testAddWithANameAndAConfigurationAddsAnElement(): void {
        $this->_known(null, function () {
            $form = $this->_form();
            $form->add('email', ['element' => 'email', 'label' => 'Email']);

            $this->assertTrue($form->elements()->has('email'));
            $this->assertFalse($form->groups()->has('email'));
        });
    }

    public function testAddWithANameAndAButtonConfigurationAddsAButton(): void {
        $this->_known(null, function () {
            $form = $this->_form();
            $button = $form->add('save', ['type' => 'submit', 'text' => 'Save']);

            $this->assertSame($button, $form->buttons()->get('save'));
            $this->assertFalse($form->elements()->has('save'));
        });
    }

    public function testAddWithANameAndAListThrows(): void {
        $this->_known(null, function () {
            $form = $this->_form();
            try {
                $form->add('items', [['element' => 'number', 'name' => 'qty']]);
                $this->fail('add(name, [list]) still adds something');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('addGroup', $e->getMessage());
            }
            $this->assertFalse($form->groups()->has('items'));
        });
    }

    public function testTheHtmlTagElementSaysWhatToDo(): void {
        try {
            $this->_form()->addElement('heading', ['element' => 'htmlTag', 'tag' => 'h3', 'text' => 'Billing']);
            $this->fail('htmlTag should throw');
        } catch (\FormException $exception) {
            $this->assertStringContainsString('template', $exception->getMessage());
        }
        $this->assertFileDoesNotExist(dirname(__DIR__, 2) . '/src/Form/Element/HtmlTag.php');
    }

    public function testTheRemovedApiSaysWhatToDo(): void {
        $this->_known(null, function () {
            foreach (['translate', 'allow', 'deny', 'flattenData', 'startup'] as $method) {
                $this->assertFalse(method_exists(Form::class, $method), "Form::$method() is gone");
            }
            $some = [['element' => 'text', 'name' => 'x']];
            foreach (['flattenData' => true, 'translate' => true, 'duplicate' => true, 'elements' => $some, 'fieldsets' => $some, 'groups' => $some, 'buttons' => $some] as $option => $value) {
                try {
                    $this->_form([$option => $value]);
                    $this->fail("The option $option is still accepted");
                } catch (\FormException $e) {
                    $this->assertStringContainsString("\"$option\"", $e->getMessage());
                }
            }
            // An empty value does nothing, so it is let through (a URL's '0')
            $this->assertInstanceOf(Form::class, $this->_form(['duplicate' => '0', 'flattenData' => false, 'elements' => []]));
            try {
                new class(['form' => 'f', 'action' => '/t', 'submittedData' => []]) extends Form {
                    public function startup() {}
                };
                $this->fail('A startup() of a form class is silently ignored');
            } catch (\FormException $e) {
                $this->assertStringContainsString('initialize()', $e->getMessage());
            }
        });
    }

    public function testAddWithAnArrayAddsAnElementOrAButton(): void {
        $this->_known(null, function () {
            $form = $this->_form();
            $element = $form->add(['name' => 'email', 'element' => 'email']);
            $button = $form->add(['name' => 'save', 'type' => 'submit', 'text' => 'Save']);

            $this->assertInstanceOf(Element::class, $element);
            $this->assertTrue($form->buttons()->has('save'));
            $this->assertNotInstanceOf(Element::class, $button);
        });
    }

    public function testTheAddMethodsReturnWhatTheyAdd(): void {
        $this->_known(null, function () {
            $form = $this->_form();
            $this->assertInstanceOf(Element::class, $form->addElement('email', ['element' => 'email']));
            $this->assertNotNull($form->addGroup(['group' => 'items', 'elements' => [['element' => 'number', 'name' => 'qty']]]));
            $this->assertNotNull($form->addButton(['name' => 'save', 'type' => 'submit', 'text' => 'Save']));
        });
    }

    public function testAnUnknownElementTypeFailsWhenLoaded(): void {
        $this->_known('FORM-34', function () {
            $form = $this->_form();
            try {
                $form->elements()->loadAll([['element' => 'no_such_type', 'name' => 'x']]);
            } catch (\ErrorException $e) {
                throw $e;
            } catch (\Exception $e) {
                $this->assertStringContainsString('no_such_type', $e->getMessage());
                return;
            }
            $this->fail('An unknown element type loads as ' . get_class($form->elements()->get('x')));
        });
    }

    // ---------------------------------------------------------------
    // Options and the <form> tag
    // ---------------------------------------------------------------

    public function testAnOptionGivenAsFalseIsApplied(): void {
        $this->_known(null, function () {
            $form = $this->_form(['ajax' => false]);
            $this->assertFalse($form->ajax());
            $this->assertStringNotContainsString('form-ajax', self::_classes($form));
        });
    }

    public function testSettersWorkOnANewRecord(): void {
        $this->_known(null, function () {
            $form = $this->_form(['data' => new Entity([])]);
            $form->ajax(false);
            $form->action('/elsewhere');
            $this->assertStringNotContainsString('form-ajax', self::_classes($form));
            $this->assertSame('/elsewhere', $form->attributes()->get('action'));
        });
    }

    public function testSettersWorkOnARecordBeingEdited(): void {
        $this->_known(null, function () {
            $form = $this->_form(['data' => self::_entity()]);
            $form->ajax(false);
            $form->action('/elsewhere');
            $form->disable(true);
            $this->assertStringNotContainsString('form-ajax', self::_classes($form));
            $this->assertSame('/elsewhere', $form->attributes()->get('action'));
            $this->assertNotEmpty($form->attributes()->get('disabled'));
        });
    }

    public function testAnEditFormHasTheEditClass(): void {
        $this->_known(null, function () {
            $form = $this->_form(['data' => self::_entity()]);
            $this->assertStringContainsString('edit', self::_classes($form));
        });
    }

    // ---------------------------------------------------------------
    // Validation
    // ---------------------------------------------------------------

    public function testNothingPostedIsNotValid(): void {
        $this->_known(null, function () {
            $form = $this->_form(['data' => self::_entity()]);
            $form->elements()->loadAll([['element' => 'text', 'name' => 'name']]);
            $this->assertFalse($form->submitted());
            $this->assertFalse($form->isValid());
        });
    }

    public function testInvalidateAfterTheValidation(): void {
        $this->_known(null, function () {
            $form = $this->_form(['submittedData' => ['email' => 'ana@example.com']]);
            $form->elements()->loadAll([['element' => 'email', 'name' => 'email']]);
            $this->assertTrue($form->isValid());

            $form->invalidate('email', 'Taken.');
            $this->assertFalse($form->isValid());
            $this->assertFalse($form->toArray()['isValid']);
        });
    }

    public function testInvalidateInAfterValidationMakesTheFormInvalid(): void {
        $this->_known(null, function () {
            $form = $this->_form(['submittedData' => ['email' => 'ana@example.com']], ContractForm::class);
            $form->elements()->loadAll([['element' => 'email', 'name' => 'email']]);
            $form->afterValidation = function (Form $form) {
                $form->invalidate('email', 'Taken.');
            };

            $this->assertFalse($form->isValid());
            $this->assertSame('Taken.', $form->elements()->get('email')->error());
        });
    }

    public function testTheEventCanStillRejectTheForm(): void {
        $this->_known(null, function () {
            $form = $this->_form(['submittedData' => ['email' => 'ana@example.com']], ContractForm::class);
            $form->elements()->loadAll([['element' => 'email', 'name' => 'email']]);
            $form->afterValidation = function (Form $form, $event) {
                $event->data('valid', false);
            };

            $this->assertFalse($form->isValid());
        });
    }

    public function testTheFormsOwnErrorMakesItInvalidAndReachesTheJson(): void {
        $this->_known(null, function () {
            $form = $this->_form(['submittedData' => ['email' => 'ana@example.com']], ContractForm::class);
            $form->elements()->loadAll([['element' => 'email', 'name' => 'email']]);
            $form->afterValidation = function (Form $form) {
                $form->error('The record was changed by someone else.');
            };

            $this->assertFalse($form->isValid());
            $this->assertSame('The record was changed by someone else.', $form->error());
            $json = $form->toArray();
            $this->assertFalse($json['isValid']);
            $this->assertSame('The record was changed by someone else.', $json['error']);
        });
    }

    public function testAFormErrorSetAfterTheValidationMakesItInvalid(): void {
        $this->_known(null, function () {
            $form = $this->_form(['submittedData' => ['email' => 'ana@example.com']]);
            $form->elements()->loadAll([['element' => 'email', 'name' => 'email']]);
            $this->assertTrue($form->isValid());
            $this->assertNull($form->toArray()['error']);

            $form->error('Could not save.');
            $this->assertFalse($form->isValid());
            $this->assertFalse($form->toArray()['isValid']);
        });
    }

    public function testOpenShowsTheFormsOwnError(): void {
        $this->_known(null, function () {
            $form = $this->_form(['submittedData' => []]);
            $helper = new \Nata\View\Helper\Form(new \Nata\View\View());

            $html = $helper->open(['form' => $form]);
            $helper->close();
            // A live region: in the page (never `hidden`) before any message,
            // or screen readers may not announce it; the CSS takes it out of the flow
            $this->assertMatchesRegularExpression('/<div id="form-[^"]+-error" class="nata-form-error" role="alert" data-nata-form-error><span data-nata-form-error-message><\/span><\/div>/', $html, 'An empty box for the scripts, never hidden');

            $form->error('Could not <save>.');
            $html = $helper->open(['form' => $form]);
            $helper->close();
            $this->assertStringContainsString('nata-form-error nata-form-error--visible" role="alert" data-nata-form-error>', $html);
            $this->assertStringContainsString('Could not &lt;save&gt;.', $html);
        });
    }

    public function testFieldsetsAreGoneWithAMessage(): void {
        $this->_known(null, function () {
            $form = $this->_form();
            foreach ([fn () => $form->addFieldset('address', []), fn () => $form->fieldsets()] as $call) {
                try {
                    $call();
                    $this->fail('Form fieldsets still work');
                } catch (\FormException $e) {
                    $this->assertStringContainsString('removed in NataPHP 3.2', $e->getMessage());
                }
            }
        });
    }

    public function testInvalidateReachesAGroupRowElement(): void {
        $this->_known(null, function () {
            $form = $this->_form(['submittedData' => ['items' => [['qty' => '1'], ['qty' => '2']]]]);
            $form->groups()->load(['group' => 'items', 'elements' => [['element' => 'number', 'name' => 'qty']]]);
            $this->assertTrue($form->isValid());

            $form->invalidate('items.1.qty', 'Out of stock.');
            $this->assertFalse($form->isValid());
            $this->assertSame('Out of stock.', $form->groups()->get('items')->rows(1)->elements()->get('qty')->error());
            $this->assertFalse($form->toArray()['isValid']);
        });
    }

    public function testAnErrorSetLaterOnAGroupRowElementMakesTheJsonInvalid(): void {
        $this->_known(null, function () {
            $form = $this->_form(['submittedData' => ['items' => [['qty' => '1']]]]);
            $form->groups()->load(['group' => 'items', 'elements' => [['element' => 'number', 'name' => 'qty']]]);
            $this->assertTrue($form->isValid());

            $form->groups()->get('items')->rows(0)->elements()->get('qty')->error('Out of stock.');
            $this->assertFalse($form->toArray()['isValid']);
        });
    }

    public function testInvalidateAnUnknownFieldThrows(): void {
        $this->_known(null, function () {
            $form = $this->_form(['submittedData' => ['email' => 'ana@example.com']]);
            $form->elements()->loadAll([['element' => 'email', 'name' => 'email']]);
            $form->isValid();

            $this->expectException(InvalidArgumentException::class);
            $form->invalidate('missing', 'x');
        });
    }

    public function testFilesWithoutAllowFilesGiveAMessage(): void {
        $this->_known(null, function () {
            $_FILES = ['f' => ['name' => ['doc' => 'a.pdf'], 'tmp_name' => ['doc' => '/tmp/x'], 'error' => ['doc' => 0], 'size' => ['doc' => 1], 'type' => ['doc' => 'application/pdf']]];
            $form = $this->_form(['submittedData' => ['name' => 'Ana']]);
            $form->elements()->loadAll([['element' => 'text', 'name' => 'name']]);

            $this->assertFalse($form->isValid());
            $this->assertNotEmpty($form->toArray()['error'] ?? null, 'The JSON says why the form was refused');
        });
    }

    // ---------------------------------------------------------------
    // Data
    // ---------------------------------------------------------------

    public function testAValidFormSetsTheEntity(): void {
        $this->_known(null, function () {
            $entity = self::_entity(['name' => 'Ana']);
            $form = $this->_form(['data' => $entity, 'submittedData' => ['name' => 'Rita']]);
            $form->elements()->loadAll([['element' => 'text', 'name' => 'name']]);

            $this->assertTrue($form->isValid());
            $this->assertSame('Rita', $entity->name);
        });
    }

    public function testAReadOnlyFieldNeverWritesTheEntity(): void {
        $this->_known(null, function () {
            // A new record: the field shows its value, the record does not get it
            $entity = new Entity(['name' => 'Ana']);
            $form = $this->_form(['data' => $entity, 'submittedData' => ['name' => 'Ana', 'status' => 'published']]);
            $form->elements()->loadAll([
                ['element' => 'text', 'name' => 'name'],
                ['element' => 'text', 'name' => 'status', 'value' => 'draft', 'readOnly' => true],
            ]);
            $this->assertTrue($form->isValid());
            $this->assertFalse($entity->has('status'));

            // An edit: the record's value stays, whatever is posted
            $entity = self::_entity(['name' => 'Ana', 'status' => 'draft']);
            $form = $this->_form(['data' => $entity, 'submittedData' => ['name' => 'Rita', 'status' => 'published']]);
            $form->elements()->loadAll([
                ['element' => 'text', 'name' => 'name'],
                ['element' => 'text', 'name' => 'status', 'readOnly' => true],
            ]);
            $this->assertStringContainsString('value="draft"', $form->elements()->get('status')->control());
            $this->assertTrue($form->isValid());
            $this->assertSame('Rita', $entity->name);
            $this->assertSame('draft', $entity->status);
        });
    }

    public function testTheTechnicalFieldsDoNotReachTheEntity(): void {
        $this->_known(null, function () {
            $entity = self::_entity(['name' => 'Ana']);
            $form = $this->_form(['data' => $entity, 'timestamp' => '2026-12-08 10:00:00', 'submittedData' => [
                'name' => 'Rita', '___timestamp' => strtotime('2026-12-08 10:00:00'),
            ]]);
            $form->elements()->loadAll([
                ['element' => 'text', 'name' => 'name'],
                ['type' => 'hidden', 'name' => '_csrfToken', 'value' => 'token', 'readOnly' => true],
            ]);

            $this->assertTrue($form->isValid());
            $this->assertFalse($entity->has('_csrfToken'), '_csrfToken is not a property of the record');
            $this->assertFalse($entity->has('___timestamp'), '___timestamp is not a property of the record');
        });
    }

    public function testAnInvalidFormLeavesTheEntityAsItWas(): void {
        $this->_known('FORM-29', function () {
            $entity = self::_entity(['name' => 'Ana', 'email' => 'ana@example.com']);
            $form = $this->_form(['data' => $entity, 'submittedData' => ['name' => 'Rita', 'email' => 'not an email']]);
            $form->elements()->loadAll([
                ['element' => 'text', 'name' => 'name'],
                ['element' => 'email', 'name' => 'email'],
            ]);

            $this->assertFalse($form->isValid());
            $this->assertSame('Ana', $entity->name, 'In 4.0 the record changes only when the whole form is valid');
        });
    }

    public function testReadingTheSubmittedDataLeavesTheRequestAlone(): void {
        $this->_known('FORM-30', function () {
            $request = new class('/t', false) extends Request {
                public function getSession() {
                    return new class {
                        public function read($key) { return null; }
                        public function write($key, $value) {}
                    };
                }
            };
            $request->data(['f' => ['name' => 'Ana'], 'other' => 'x']);

            $method = $_SERVER['REQUEST_METHOD'] ?? null;
            $_SERVER['REQUEST_METHOD'] = 'POST';
            try {
                $form = new Form(['form' => 'f', 'action' => '/t']);
                $form->request($request);
                $this->assertSame(['name' => 'Ana'], $form->submittedData());
            } finally {
                if ($method === null) {
                    unset($_SERVER['REQUEST_METHOD']);
                } else {
                    $_SERVER['REQUEST_METHOD'] = $method;
                }
            }
            $this->assertSame(['name' => 'Ana'], $request->data('f'), 'The request still has the form\'s data under its key');
        });
    }

    // ---------------------------------------------------------------
    // Rendering and the registry
    // ---------------------------------------------------------------

    public function testRenderRendersEveryFieldOnce(): void {
        $this->_known(null, function () {
            $form = $this->_form();
            $form->elements()->loadAll([
                ['element' => 'text', 'name' => 'name'],
                ['type' => 'hidden', 'name' => '_csrfToken', 'value' => 'token', 'readOnly' => true],
            ]);
            $html = $form->render();

            $this->assertSame(1, substr_count($html, 'name="f[name]"'));
            $this->assertSame(1, substr_count($html, '_csrfToken'));
        });
    }

    public function testTheRegistryGivesTheSameFormTwice(): void {
        $this->_known(null, function () {
            $config = ['className' => Form::class, 'action' => '/t', 'submittedData' => []];
            $first = FormRegistry::get('Contract', $config);
            $this->assertSame($first, FormRegistry::get('Contract', $config));
        });
    }

    public function testTheRegistryRefusesOtherOptionsForALoadedForm(): void {
        $this->_known(null, function () {
            FormRegistry::get('Contract', ['className' => Form::class, 'action' => '/t', 'submittedData' => []]);
            $this->expectException(\RuntimeException::class);
            FormRegistry::get('Contract', ['className' => Form::class, 'action' => '/other', 'submittedData' => []]);
        });
    }

}
