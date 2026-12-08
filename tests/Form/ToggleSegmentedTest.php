<?php
/**
 * A yes/no as one switch, and radios as a segmented control: different
 * controls for the same element and the same posted values.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\OptionRegistry;
use PHPUnit\Framework\TestCase;

class ToggleSegmentedTest extends TestCase {

    private $_themes;
    private $_development;
    private $_valueAsKey;

    protected function setUp(): void {
        $this->_themes = Configure::read('Form');
        $this->_development = Configure::read('development');
        Configure::write('development', true);
        Configure::write('Form.theme', 'nata');
        $this->_valueAsKey = OptionRegistry::valueAsKey();
        OptionRegistry::valueAsKey(true);
    }

    protected function tearDown(): void {
        Configure::write('Form', $this->_themes);
        Configure::write('development', $this->_development);
        OptionRegistry::valueAsKey($this->_valueAsKey);
    }

    private function _form(array $element, ?array $submitted = null, ?array $model = null): array {
        $form = new Form([
            'form' => 'test',
            'action' => '/test',
            'data' => $model,
            'submittedData' => $submitted === null ? [] : $submitted + ['other' => 'x'],
        ]);
        $form->elements()->loadAll([$element]);
        return [$form, $form->elements()->get($element['name'])];
    }

    public function testAYesnoToggleIsOneSwitchNamedByTheLabel(): void {
        [, $field] = $this->_form(['type' => 'yesno', 'name' => 'news', 'label' => 'Newsletter', 'widget' => 'toggle']);
        $html = $field->render();

        $this->assertSame(1, substr_count($html, 'role="switch"'), $html);
        $this->assertStringContainsString('<label for="test-news"', $html, 'A label for the switch, not a group');
        $this->assertStringNotContainsString('role="group"', $html);
        $this->assertStringContainsString('<input name="test[news]" type="hidden" value="0">', $html, 'Off sends no');
        $this->assertMatchesRegularExpression('~<input[^>]*id="test-news"[^>]*value="1"~', $html);
        $this->assertStringNotContainsString(' required', $html);
    }

    public function testAYesnoToggleShowsTheModelValue(): void {
        [, $field] = $this->_form(['type' => 'yesno', 'name' => 'news', 'widget' => 'toggle'], null, ['news' => true]);
        $this->assertMatchesRegularExpression('~role="switch"[^>]*checked|checked[^>]*role="switch"~', $field->control());

        [, $field] = $this->_form(['type' => 'yesno', 'name' => 'news', 'widget' => 'toggle'], null, ['news' => false]);
        $this->assertDoesNotMatchRegularExpression('~<input[^>]*role="switch"[^>]*checked~', $field->control());
    }

    public function testAYesnoToggleOffIsNoNotEmpty(): void {
        [$form, $field] = $this->_form(['type' => 'yesno', 'name' => 'news', 'required' => true, 'widget' => 'toggle'], ['news' => '0']);

        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertEquals(false, $form->data('news'), 'No, not empty');
    }

    public function testADisabledToggleSendsNothing(): void {
        [, $field] = $this->_form(['type' => 'yesno', 'name' => 'news', 'disabled' => true, 'widget' => 'toggle']);
        $html = $field->control();

        $this->assertMatchesRegularExpression('~<input[^>]*type="hidden"[^>]*disabled~', $html);
    }

    public function testACheckboxListAsTogglesStaysAGroup(): void {
        [, $field] = $this->_form(['type' => 'checkbox', 'name' => 'tags', 'multiple' => true, 'options' => [1 => 'A', 2 => 'B'], 'widget' => 'toggle']);
        $html = $field->render();

        $this->assertSame(2, substr_count($html, 'role="switch"'));
        $this->assertStringContainsString('role="group"', $html);
    }

    public function testARadioOfThreeOptionsAsToggleIsNotOneSwitch(): void {
        [, $field] = $this->_form(['type' => 'radio', 'name' => 'size', 'options' => ['s' => 'S', 'm' => 'M', 'l' => 'L'], 'widget' => 'toggle']);

        $this->assertSame(3, substr_count($field->control(), 'role="switch"'));
    }

    public function testSegmentedIsARadiogroupOfLabelledRadios(): void {
        [, $field] = $this->_form(['type' => 'radio', 'name' => 'size', 'label' => 'Size', 'required' => true, 'options' => ['s' => 'S', 'm' => 'M', 'l' => 'L'], 'widget' => 'segmented'], null, ['size' => 'm']);
        $html = $field->render();

        $this->assertStringContainsString('role="radiogroup"', $html);
        $this->assertSame(3, substr_count($html, 'type="radio"'));
        $this->assertSame(3, substr_count($html, 'class="sr-only"'));
        $this->assertSame(3, substr_count($html, ' required'), 'Each radio of a required group');
        $this->assertMatchesRegularExpression('~value="m"[^>]*checked~', $html);
        $this->assertStringContainsString('has-[:checked]:bg-white', $html);
        $this->assertStringContainsString('<span>M</span>', $html);
    }

    public function testSegmentedPostsLikeRadios(): void {
        $element = ['type' => 'radio', 'name' => 'size', 'options' => ['s' => 'S', 'm' => 'M'], 'widget' => 'segmented'];

        [$form] = $this->_form($element, ['size' => 'm']);
        $this->assertTrue($form->isValid());

        [$form] = $this->_form($element, ['size' => 'xl']);
        $this->assertFalse($form->isValid(), 'Not an option');
    }

    public function testTheDaisyuiTheme(): void {
        Configure::write('Form.theme', 'daisyui');
        [, $field] = $this->_form(['type' => 'radio', 'name' => 'size', 'options' => ['s' => 'S', 'm' => 'M'], 'widget' => 'segmented']);
        $this->assertStringContainsString('class="join"', $field->control());

        [, $field] = $this->_form(['type' => 'yesno', 'name' => 'news', 'widget' => 'toggle']);
        $this->assertStringContainsString('toggle toggle-primary', $field->control());
    }

}
