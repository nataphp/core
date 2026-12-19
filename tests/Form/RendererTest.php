<?php
/**
 * NataPHP 3.0 – the controls are written in PHP (widgets), the theme gives
 * the classes and the templates around them, and the render options never
 * change the element.
 */

namespace Nata\Test\Form;

use FormException;
use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\Core\Plugin;
use Nata\Form\Form;
use Nata\Form\OptionRegistry;
use Nata\Form\Renderer;
use Nata\Form\Theme;
use PHPUnit\Framework\TestCase;

class RendererTest extends TestCase {

    private $_development;

    private $_valueAsKey;

    private $_themes;

    protected function setUp(): void {
        $this->_valueAsKey = OptionRegistry::valueAsKey();
        OptionRegistry::valueAsKey(true);
        $this->_themes = Configure::read('Form');
        Configure::write('Form.theme', 'daisyui');
        $this->_development = Configure::read('development');
        Configure::write('development', true);
        Renderer::reset();
    }

    protected function tearDown(): void {
        OptionRegistry::valueAsKey($this->_valueAsKey);
        Configure::write('Form', $this->_themes);
        Configure::write('development', $this->_development);
        Renderer::reset();
    }

    private function _form(array $elements): Form {
        $form = new Form(['form' => 'test', 'submittedData' => [], 'action' => '/test']);
        $form->elements()->loadAll($elements);
        return $form;
    }

    private function _field(array $element, array $options = []): string {
        return $this->_form([$element])->elements()->get($element['name'])->render($options);
    }

    private function _control(array $element, array $options = []): string {
        return $this->_form([$element])->elements()->get($element['name'])->control($options);
    }

/**
 * An empty error box is `hidden`, so it takes no room even without the core
 * CSS; a box with an error is not.
 */
    public function testAnEmptyErrorBoxIsHidden(): void {
        foreach (['nata', 'daisyui'] as $theme) {
            Configure::write('Form.theme', $theme);
            Renderer::reset();
            foreach (['field', 'horizontal'] as $layout) {
                $form = $this->_form([['type' => 'text', 'name' => 'title', 'label' => 'Title']]);
                $element = $form->elements()->get('title');
                $this->assertMatchesRegularExpression('/<div id="test-title-error" class="[^"]*" hidden>/', $element->render(['layout' => $layout]), "$theme $layout");

                $element->error('Too short.');
                $html = $element->render(['layout' => $layout]);
                $this->assertMatchesRegularExpression('/<div id="test-title-error" class="[^"]*nata-field-error--visible[^"]*">/', $html, "$theme $layout");
                $this->assertStringContainsString('Too short.', $html);
            }
        }
    }

/**
 * The label of a field with an error gets the theme's `invalidLabel`
 * classes, not a class written in the template: 'nata' has text-red-500, and
 * a theme that extends it can drop it.
 */
    public function testTheInvalidLabelClassComesFromTheTheme(): void {
        Configure::write('Form.theme', 'nata');
        Configure::write('Form.themes.plain', ['extends' => 'nata', 'classes' => ['label' => '', 'invalidLabel' => '']]);
        Renderer::reset();

        $form = $this->_form([['type' => 'text', 'name' => 'title', 'label' => 'Title']]);
        $element = $form->elements()->get('title');
        $element->error('Too short.');

        $this->assertMatchesRegularExpression('/<label for="test-title" class="[^"]*text-red-500[^"]*"/', $element->render());
        $plain = $element->render(['theme' => 'plain']);
        $this->assertStringNotContainsString('text-red-500', $plain);
        $this->assertStringNotContainsString('class=" ', $plain);
        $this->assertSame('', Theme::get('daisyui')->class('invalidLabel'), 'daisyui marks the field, not the label');
    }

/**
 * A theme of a plugin ('plugin' in its configuration) finds its templates in
 * the plugin's templates/Form/<theme>/, after the app's.
 */
    public function testAThemeFindsTheTemplatesOfItsPlugin(): void {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nata-theme-plugin-' . uniqid();
        $folder = $root . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'Form' . DIRECTORY_SEPARATOR . 'site';
        mkdir($folder, 0777, true);
        file_put_contents($folder . DIRECTORY_SEPARATOR . 'field.tpl', '<p class="site-field">{$field.label}</p>');
        Plugin::load('ThemePluginTest', ['path' => $root]);
        try {
            Configure::write('Form.themes.site', ['extends' => 'nata', 'plugin' => 'ThemePluginTest']);
            Renderer::reset();
            $this->assertSame($folder . DIRECTORY_SEPARATOR . 'field.tpl', Theme::get('site')->template('field'));
            $this->assertStringContainsString('<p class="site-field">Title</p>', $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title'], ['theme' => 'site']));

            // Without 'plugin' the theme uses the templates of the one it extends
            Configure::write('Form.themes.site', ['extends' => 'nata']);
            Renderer::reset();
            $this->assertStringNotContainsString('site-field', $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title'], ['theme' => 'site']));
        } finally {
            Plugin::unload('ThemePluginTest');
            unlink($folder . DIRECTORY_SEPARATOR . 'field.tpl');
            rmdir($folder);
            rmdir(dirname($folder));
            rmdir(dirname($folder, 2));
            rmdir($root);
        }
    }

    public function testFieldHasLabelControlDescriptionAndErrorHooks(): void {
        $html = $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title', 'required' => true, 'description' => 'Short']);

        $this->assertStringContainsString('class="form-group test-title', $html);
        $this->assertStringContainsString('<label for="test-title"', $html);
        $this->assertStringContainsString('aria-hidden="true">*</span>', $html);
        $this->assertStringContainsString('<p id="test-title-description"', $html);
        $this->assertStringContainsString('<div id="test-title-error" class="nata-field-error" hidden>', $html);
        $this->assertStringContainsString('<span data-nata-form-error-message>', $html);
        $this->assertStringContainsString('aria-describedby="test-title-description test-title-error"', $html);
    }

    public function testAnErrorMarksTheFieldAndTheControl(): void {
        $form = $this->_form([['type' => 'text', 'name' => 'title', 'label' => 'Title']]);
        $form->invalidate('title', 'Too <short>');
        $html = $form->elements()->get('title')->render();

        $this->assertStringContainsString('nata-field--invalid', $html);
        $this->assertStringContainsString('nata-field-error nata-field-error--visible', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('input-error', $html);
        $this->assertStringContainsString('Too &lt;short&gt;', $html);
    }

    public function testRenderOptionsDoNotChangeTheElement(): void {
        $form = $this->_form([['type' => 'text', 'name' => 'title', 'label' => 'Title']]);
        $element = $form->elements()->get('title');

        $first = $element->render();
        $element->render(['class' => 'input-lg', 'label' => false, 'attrs' => ['data-x' => 1]]);

        $this->assertSame($first, $element->render());
    }

    public function testClassIsAddedOrReplaced(): void {
        $element = ['type' => 'text', 'name' => 'title', 'label' => 'Title'];

        $this->assertStringContainsString('class="input input-bordered w-full input-lg"', $this->_control($element, ['class' => 'input-lg']));
        $this->assertStringContainsString('class="input-ghost"', $this->_control($element, ['class' => 'input-ghost', 'replace_class' => true]));
    }

    public function testAttributesOrderAndBooleans(): void {
        $html = $this->_control(['type' => 'text', 'name' => 'title', 'required' => true, 'maxLength' => 10, 'value' => 'a"b'], ['attrs' => ['data-flag' => false, 'autofocus' => true]]);

        $this->assertSame(
            '<input id="test-title" name="test[title]" type="text" value="a&quot;b" class="input input-bordered w-full" autofocus required maxlength="10" aria-describedby="test-title-counter test-title-error" data-flag="false">',
            $html
        );
    }

    public function testFalseRemovesAnAttribute(): void {
        $html = $this->_control(['type' => 'text', 'name' => 'title', 'maxLength' => 10], ['attrs' => ['maxlength' => false]]);

        $this->assertStringNotContainsString('maxlength', $html);
    }

    public function testAThemeCanLeaveOutAConstraint(): void {
        Configure::write('Form.themes.counter', ['extends' => 'daisyui', 'constraints' => ['maxlength' => false]]);

        $html = $this->_control(['type' => 'text', 'name' => 'title', 'maxLength' => 10], ['theme' => 'counter']);

        $this->assertStringNotContainsString('maxlength', $html);
    }

    public function testNoRequiredOnADisabledControl(): void {
        $html = $this->_control(['type' => 'text', 'name' => 'title', 'required' => true, 'disabled' => true]);

        $this->assertStringNotContainsString(' required', $html);
    }

    public function testLabelAsPlaceholder(): void {
        $html = $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title', 'required' => true], ['label' => 'placeholder']);

        $this->assertStringNotContainsString('<label', $html);
        $this->assertStringContainsString('placeholder="Title *"', $html);
        $this->assertStringContainsString('aria-label="Title"', $html);
    }

/**
 * The <option>s: the plain ones take a short path (no attributes of their
 * own), the others the general one; both write the same HTML as 3.1.
 */
    public function testSelectOptions(): void {
        $options = [
            'draft' => 'Draft & <new>',
            'tip' => ['label' => 'Tip', 'value' => 'tip', 'description' => 'A "hint"'],
            'archived' => ['label' => 'Archived', 'value' => 'archived', 'disabled' => true, 'description' => 'Hidden "from" the site',
                'attrs' => ['data' => ['color' => 'grey', 'someKey' => 'x'], 'class' => 'text-gray-500  extra', 'id' => 'ignored']],
            ['label' => 'Large', 'value' => 'l', 'attrs' => ['data' => ['price' => 3, 'flag' => false]]],
            'zero' => '0',
        ];
        $html = $this->_control(['element' => 'select', 'name' => 's', 'options' => $options, 'value' => 'l']);
        preg_match_all('#<option[^>]*>[^<]*</option>#', $html, $found);

        $this->assertSame([
            '<option value="draft">Draft &amp; &lt;new&gt;</option>',
            '<option value="tip" title="A &quot;hint&quot;">Tip</option>',
            '<option value="archived" class="text-gray-500 extra" title="Hidden &quot;from&quot; the site" disabled data-color="grey" data-some-key="x">Archived</option>',
            '<option value="l" selected data-price="3" data-flag="false">Large</option>',
            '<option value="zero">0</option>',
        ], $found[0]);

        $html = $this->_control(['element' => 'select', 'name' => 's', 'options' => ['draft' => 'Draft'], 'value' => 'draft', 'disabled' => true]);
        $this->assertStringContainsString('<option value="draft" disabled selected>Draft</option>', $html);
    }

    public function testLabelAsPlaceholderOfASelectIsItsEmptyOption(): void {
        $html = $this->_control(['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => [1 => 'Open']], ['label' => 'placeholder']);

        $this->assertStringContainsString('<option value="">Status</option>', $html);
        $this->assertStringNotContainsString('placeholder=', $html);
    }

    public function testHiddenAndLayoutFalseAreTheControlOnly(): void {
        $this->assertSame('<input id="test-ref" name="test[ref]" type="hidden" value="x">', $this->_field(['type' => 'hidden', 'name' => 'ref', 'value' => 'x']));
        $this->assertStringNotContainsString('form-group', $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title'], ['layout' => false]));
    }

    public function testCheckboxListIsAGroupWithoutRequiredOnEachBox(): void {
        $html = $this->_field(['type' => 'checkbox', 'name' => 'tags', 'label' => 'Tags', 'required' => true, 'options' => [1 => 'A', 2 => 'B']]);

        $this->assertStringContainsString('<span id="test-tags-label"', $html);
        $this->assertStringContainsString('role="group" aria-labelledby="test-tags-label"', $html);
        $this->assertStringNotContainsString(' required', $html);
    }

    public function testSingleCheckboxHasItsZero(): void {
        $html = $this->_control(['type' => 'checkbox', 'name' => 'terms', 'multiple' => false, 'options' => [1 => 'I accept']]);

        $this->assertStringContainsString('type="hidden" value="0"', $html);
        $this->assertStringNotContainsString('role="group"', $html);
    }

    public function testFiscalIdIsText(): void {
        $html = $this->_control(['type' => 'fiscalId', 'name' => 'nif']);

        $this->assertStringContainsString('type="text"', $html);
        $this->assertStringContainsString('inputmode="numeric"', $html);
    }

    public function testColorIsATextInputForThePicker(): void {
        $html = $this->_control(['type' => 'color', 'name' => 'brand', 'value' => '#F00', 'swatches' => ['#2563EB', '16a34a']]);

        $this->assertStringContainsString('type="text"', $html);
        $this->assertStringContainsString('value="#ff0000"', $html);
        $this->assertStringContainsString('data-nata-color', $html);
        $this->assertStringContainsString('maxlength="7"', $html);
        $this->assertStringContainsString('data-swatches="[&quot;#2563eb&quot;,&quot;#16a34a&quot;]"', $html);
        $this->assertStringContainsString('font-mono', $html);
    }

    public function testColorCanBeTheBrowsersPicker(): void {
        $html = $this->_control(['type' => 'color', 'name' => 'brand', 'value' => '#2563eb', 'attrs' => ['type' => 'color']]);

        $this->assertStringContainsString('type="color"', $html);
        $this->assertStringNotContainsString('data-nata-color', $html);
    }

    public function testColorSwatchesMustBeHexadecimal(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->_control(['type' => 'color', 'name' => 'brand', 'swatches' => ['red']]);
    }

    public function testAnotherWidget(): void {
        $html = $this->_control(['type' => 'checkbox', 'name' => 'active', 'multiple' => false, 'options' => [1 => 'On']], ['widget' => 'toggle']);

        $this->assertStringContainsString('role="switch"', $html);
    }

    public function testHorizontalLayout(): void {
        $html = $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title'], ['layout' => 'horizontal']);

        $this->assertStringContainsString('sm:flex-row', $html);
    }

    public function testMissingLayoutTemplateThrows(): void {
        $this->expectException(FormException::class);
        $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title'], ['layout' => 'nope']);
    }

    public function testThemeClassFallsBackToItsParentAndShorterKey(): void {
        Configure::write('Form.themes.mine', ['extends' => 'daisyui', 'classes' => ['input' => 'my-input']]);
        $theme = Theme::get('mine');

        $this->assertSame('my-input', $theme->class('input.color'));
        $this->assertSame(Theme::get('daisyui')->class('select'), $theme->class('select'));
    }

    public function testPattern(): void {
        $this->assertSame('[0-9]{4}-[0-9]{3}', Renderer::pattern('/^[0-9]{4}-[0-9]{3}$/'));
        $this->assertSame('[à-ü]+', Renderer::pattern('/^[à-ü]+$/u'));
        // \p{…} names differ between PHP and JavaScript
        $this->assertNull(Renderer::pattern('/^\p{L}+$/u'));
        $this->assertNull(Renderer::pattern('/^[a-z]+$/i'));
        $this->assertNull(Renderer::pattern('/[a-z]+/'));
        $this->assertNull(Renderer::pattern('/^(?P<a>x)$/'));
        $this->assertNull(Renderer::pattern('/^x\z/'));
    }

    public function testRemovedOptionsThrow(): void {
        foreach (['theme' => 'daisyui', 'labelAsPlaceholder' => true, 'columnSize' => 3, 'template' => 'x'] as $option => $value) {
            try {
                $this->_form([['type' => 'text', 'name' => 'title', $option => $value]]);
                $this->fail("$option did not throw");
            } catch (FormException $e) {
                $this->assertStringContainsString($option, $e->getMessage());
            }
        }

        $this->expectException(FormException::class);
        (new Form(['form' => 'test', 'submittedData' => []]))->theme('daisyui');
    }

    public function testOnlyAMaximumGetsACounterNotASentence(): void {
        $html = $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title', 'maxLength' => 100, 'value' => 'ção']);

        $this->assertStringNotContainsString('Maximum length', $html);
        $this->assertStringContainsString('<span id="test-title-counter" class="block text-xs text-base-content/60 text-right mt-1 tabular-nums" data-nata-counter-for="test-title" data-max="100" data-limit-class="text-error">3/100</span>', $html);
        $this->assertStringContainsString('aria-describedby="test-title-counter test-title-error"', $html);
    }

    public function testTheCounterAtTheLimit(): void {
        $html = $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title', 'maxLength' => 3, 'value' => 'abc']);

        $this->assertStringContainsString('tabular-nums text-error"', $html);
    }

    public function testMinimumExactAndRangeGetTheirSentenceAndNoCounter(): void {
        $cases = [
            ['minLength' => 3, 'Minimum length of 3 characters'],
            ['length' => 9, 'Length of 9 characters'],
            ['minLength' => 2, 'maxLength' => 10, 'Minimum of 2 and maximum of 10 characters'],
            ['between' => [2, 10], 'Minimum of 2 and maximum of 10 characters'],
        ];
        foreach ($cases as $i => $case) {
            $sentence = array_pop($case);
            $html = $this->_field(['type' => 'text', 'name' => 'f' . $i, 'label' => 'F'] + $case);
            $this->assertStringContainsString($sentence, $html, json_encode($case));
            $this->assertStringNotContainsString('-counter', $html, json_encode($case));
        }
    }

    public function testNoCounterWhenTheMaximumIsRemovedOrTheThemeSaysNo(): void {
        $element = ['type' => 'text', 'name' => 'title', 'label' => 'Title', 'maxLength' => 10];
        $this->assertStringNotContainsString('-counter', $this->_field($element, ['attrs' => ['maxlength' => false]]));
        $this->assertStringContainsString('data-max="5"', $this->_field($element, ['attrs' => ['maxlength' => 5]]));

        Configure::write('Form.themes.quiet', ['extends' => 'daisyui', 'counter' => false]);
        $this->assertStringNotContainsString('-counter', $this->_field($element, ['theme' => 'quiet']));
        Configure::write('Form.themes.counted', ['extends' => 'daisyui', 'constraints' => ['maxlength' => false]]);
        $this->assertStringNotContainsString('-counter', $this->_field($element, ['theme' => 'counted']));
    }

    public function testNoCounterOnWidgetsWithoutText(): void {
        $this->assertStringNotContainsString('-counter', $this->_field(['type' => 'number', 'name' => 'n', 'label' => 'N', 'maxLength' => 3]));
        $this->assertStringContainsString('-counter', $this->_field(['type' => 'textarea', 'name' => 'bio', 'label' => 'Bio', 'maxLength' => 300]));
    }

    public function testDescriptionFalseHidesTheSentence(): void {
        $html = $this->_field(['type' => 'text', 'name' => 'pin', 'label' => 'PIN', 'length' => 4, 'description' => false]);

        $this->assertStringNotContainsString('Length of', $html);
    }

    public function testTheNataTheme(): void {
        $html = $this->_field(['type' => 'text', 'name' => 'title', 'label' => 'Title'], ['theme' => 'nata']);

        $this->assertStringContainsString('rounded-lg', $html);
        $this->assertStringContainsString('class="form-group test-title', $html);
    }

}
