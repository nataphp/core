<?php
/**
 * NataPHP 3.0 – the Form helper. What it remembers belongs to each
 * {Form->open} … {Form->close} (NATAPHP-26: two forms of a page with a field
 * of the same name both got it only once), and the 2.x calls still work.
 */

namespace Nata\Test\View;

use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\OptionRegistry;
use Nata\Form\Renderer;
use Nata\View\Helper\Form as FormHelper;
use Nata\View\View;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class FormHelperTest extends TestCase {

    private $_development;

    private $_valueAsKey;

    private $_config;

    private array $_deprecations = [];

    protected function setUp(): void {
        $this->_valueAsKey = OptionRegistry::valueAsKey();
        OptionRegistry::valueAsKey(true);
        $this->_config = Configure::read('Form');
        Configure::write('Form.theme', 'daisyui');
        $this->_development = Configure::read('development');
        Configure::write('development', true);
        Renderer::reset();
        $deprecated = new ReflectionProperty(FormHelper::class, '_deprecated');
        $deprecated->setAccessible(true);
        $deprecated->setValue(null, []);
        set_error_handler(function ($level, $message) {
            $this->_deprecations[] = $message;
            return true;
        }, E_USER_DEPRECATED);
    }

    protected function tearDown(): void {
        restore_error_handler();
        OptionRegistry::valueAsKey($this->_valueAsKey);
        Configure::write('Form', $this->_config);
        Configure::write('development', $this->_development);
        Renderer::reset();
    }

    private function _form(string $name): Form {
        $form = new Form(['form' => $name, 'submittedData' => [], 'action' => '/' . $name]);
        $form->elements()->loadAll([
            ['type' => 'text', 'name' => 'title', 'label' => 'Title'],
            ['type' => 'text', 'name' => 'body', 'label' => 'Body'],
            ['type' => 'hidden', 'name' => 'ref', 'value' => 'r'],
        ]);
        $form->elements()->load(['type' => 'hidden', 'name' => '_csrfToken', 'value' => 'TOKEN', 'readOnly' => true])
            ->attributes()->set('name', '_csrfToken');
        $form->addButton('submit', ['name' => 'save', 'text' => 'Save', 'type' => 'submit']);
        return $form;
    }

    private function _helper(): FormHelper {
        return new FormHelper(new View());
    }

    public function testCloseRendersTheHiddenFieldsNotRenderedAndTheToken(): void {
        $helper = $this->_helper();
        $form = $this->_form('post');

        $html = $helper->open(['form' => $form]) . $helper->field(['name' => 'title']) . $helper->close();

        $this->assertSame(1, substr_count($html, 'name="post[ref]"'));
        $this->assertSame(1, substr_count($html, 'name="_csrfToken" type="hidden" value="TOKEN"'));
        $this->assertStringEndsWith('</form>', $html);
    }

/**
 * Form.beforeRender and Form.afterRender fire once per render, whichever way
 * the template draws the form: beforeRender at {Form->open}, before anything
 * is printed (a change to an element shows), and afterRender at {Form->close}.
 */
    public function testRenderEventsFireOnceAtOpenAndClose(): void {
        $paths = [
            'open/close' => function (FormHelper $helper, Form $form, array &$log) {
                $html = $helper->open(['form' => $form]);
                $log[] = 'open';
                $html .= $helper->fields();
                $log[] = 'fields';
                return $html . $helper->close();
            },
            'render form=' => fn (FormHelper $helper, Form $form) => $helper->render(['form' => $form]),
            'render()' => fn (FormHelper $helper, Form $form) => $form->render(),
        ];
        foreach ($paths as $path => $draw) {
            $log = [];
            $form = $this->_form('post');
            $form->eventManager()->on('Form.beforeRender', function () use ($form, &$log) {
                $log[] = 'before';
                $form->elements()->get('title')->label('Changed before render');
            });
            $form->eventManager()->on('Form.afterRender', function () use (&$log) {
                $log[] = 'after';
            });

            $html = $draw($this->_helper(), $form, $log);

            $expected = $path === 'open/close' ? ['before', 'open', 'fields', 'after'] : ['before', 'after'];
            $this->assertSame($expected, $log, $path);
            $this->assertStringContainsString('Changed before render', $html, $path);
        }
    }

    public function testFieldsRendersTheRestOnce(): void {
        $helper = $this->_helper();
        $form = $this->_form('post');

        $html = $helper->open(['form' => $form])
            . $helper->field(['name' => 'title'])
            . $helper->fields()
            . $helper->close();

        $this->assertSame(1, substr_count($html, 'id="post-title"'));
        $this->assertSame(1, substr_count($html, 'id="post-body"'));
        $this->assertSame(1, substr_count($html, 'name="post[ref]"'));
    }

    public function testTwoFormsWithTheSameFieldNames(): void {
        $helper = $this->_helper();

        $html = $helper->open(['form' => $this->_form('a')]) . $helper->field(['name' => 'ref']) . $helper->close()
            . $helper->open(['form' => $this->_form('b')]) . $helper->close();

        $this->assertSame(1, substr_count($html, 'name="a[ref]"'));
        $this->assertSame(1, substr_count($html, 'name="b[ref]"'));
        $this->assertSame(2, substr_count($html, 'name="_csrfToken"'));
    }

    public function testTheSameFormOpenedTwiceGetsItsHiddenFieldsTwice(): void {
        $helper = $this->_helper();
        $form = $this->_form('post');

        $html = $helper->open(['form' => $form]) . $helper->close() . $helper->open(['form' => $form]) . $helper->close();

        $this->assertSame(2, substr_count($html, 'name="_csrfToken"'));
    }

    public function testOpenThemeLayoutAndAttributes(): void {
        $helper = $this->_helper();
        $form = $this->_form('post');

        $open = $helper->open(['form' => $form, 'theme' => 'nata', 'layout' => 'horizontal', 'class' => 'x', 'attrs' => ['role' => false, 'data-y' => 1]]);
        $field = $helper->field(['name' => 'title']);
        $helper->close();

        $this->assertStringContainsString('data-nata-form-theme="nata"', $open);
        $this->assertMatchesRegularExpression('/class="[^"]*form-horizontal x"/', $open);
        $this->assertStringNotContainsString('role=', strstr($open, '>', true));
        $this->assertStringContainsString('novalidate', $open);
        $this->assertStringContainsString('sm:flex-row', $field);
        $this->assertStringContainsString('rounded-lg', $field);
        // open does not change the form
        $this->assertSame('form', $form->attributes()->get('role'));
    }

    public function testFieldsetsAreTheTemplates(): void {
        $helper = $this->_helper();
        $form = $this->_form('post');

        // 2.x {Form->open|close fieldset=…}: a bare tag, the template's grouping
        $this->assertSame('<fieldset>', $helper->open(['form' => $form, 'fieldset' => 'main']));
        $this->assertSame('</fieldset>', $helper->close(['fieldset' => 'main']));

        foreach ([
            fn () => $helper->fieldset(['name' => 'main']),
            fn () => $helper->render(['form' => $form, 'fieldset' => 'main']),
            fn () => $helper->get(['form' => $form, 'fieldset' => 'main']),
        ] as $call) {
            try {
                $call();
                $this->fail('A form fieldset still renders');
            } catch (\FormException $e) {
                $this->assertStringContainsString('removed in NataPHP 3.2', $e->getMessage());
            }
        }
    }

    public function testRenderTheWholeForm(): void {
        $html = $this->_helper()->render(['form' => $this->_form('post')]);

        $this->assertStringStartsWith('<form ', $html);
        $this->assertSame(1, substr_count($html, 'id="post-title"'));
        $this->assertSame(1, substr_count($html, 'name="_csrfToken"'));
        $this->assertStringEndsWith('type="submit">Save</button></form>', $html);
    }

    public function testButtonsGetTheThemeClasses(): void {
        $helper = $this->_helper();
        $form = $this->_form('post');

        $helper->open(['form' => $form, 'theme' => 'daisyui']);
        $html = $helper->buttons(['class' => 'w-full']);
        $helper->close();

        $this->assertStringContainsString('class="btn btn-primary w-full"', $html);
    }

    public function testLabelAndErrorForHandMadeLayouts(): void {
        $helper = $this->_helper();
        $form = $this->_form('post');
        $form->invalidate('title', 'Required');

        $helper->open(['form' => $form]);
        $label = $helper->label(['name' => 'title']);
        $error = $helper->error(['name' => 'title']);
        $helper->close();

        $this->assertStringStartsWith('<label for="post-title"', $label);
        $this->assertSame('<div id="post-title-error" class="nata-field-error nata-field-error--visible"><span data-nata-form-error-message>Required</span></div>', $error);
    }

    public function test2xRenderFieldStillWorksAndIsDeprecatedOnce(): void {
        $helper = $this->_helper();
        $form = $this->_form('post');

        $helper->open(['form' => $form]);
        $first = $helper->render(['field' => 'title', 'add_class' => 'input-lg']);
        $helper->render(['fields' => 'body']);
        $close = $helper->close();

        $this->assertStringContainsString('input-lg', $first);
        $this->assertStringContainsString('<label for="post-title"', $first);
        $this->assertStringNotContainsString('post-body', $close);
        $this->assertCount(2, $this->_deprecations, implode("\n", $this->_deprecations));
    }

    /**
     * junta-aberta: a non-AJAX form refused once was shown again with an empty
     * _csrfToken (its value was taken from the request, where the middleware
     * had removed it), and the second submit got 403.
     */
    public function testARefusedFormShownAgainKeepsItsToken(): void {
        $form = new Form(['form' => 'post', 'submittedData' => ['title' => '', '_csrfToken' => ''], 'action' => '/post', 'ajax' => false, 'allowFiles' => true]);
        $form->elements()->loadAll([['type' => 'text', 'name' => 'title', 'label' => 'Title', 'required' => true]]);
        $form->elements()->load(['type' => 'hidden', 'name' => '_csrfToken', 'value' => 'TOKEN', 'readOnly' => true])
            ->attributes()->set('name', '_csrfToken');

        $this->assertFalse($form->isValid());
        $html = $this->_helper()->render(['form' => $form]);

        $this->assertSame(1, substr_count($html, 'name="_csrfToken"'));
        $this->assertStringContainsString('name="_csrfToken" type="hidden" value="TOKEN"', $html);
    }

    public function testUnknownNamesRenderNothing(): void {
        $helper = $this->_helper();
        $helper->open(['form' => $this->_form('post')]);

        $this->assertSame('', $helper->field(['name' => 'nope']));
        $helper->close();
    }

}
