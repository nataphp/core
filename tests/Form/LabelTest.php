<?php
/**
 * The label of an element: the element makes it (or takes one) and always
 * has one; it says what the label shows, the renderer picks its tag.
 */

namespace Nata\Test\Form;

use FormException;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\Label;
use Nata\Form\Renderer;
use Nata\Form\Theme;
use PHPUnit\Framework\TestCase;

class LabelTest extends TestCase {

    private $_theme;

    protected function setUp(): void {
        $this->_theme = Configure::read('Form.theme');
        Configure::write('Form.theme', 'nata');
        Theme::reset();
    }

    protected function tearDown(): void {
        Configure::write('Form.theme', $this->_theme);
        Configure::delete('Form.themes.opt');
        Theme::reset();
    }

    private function _element(array $element) {
        $form = new Form(['form' => 'f', 'action' => '/t', 'submittedData' => []]);
        $form->elements()->loadAll([$element + ['type' => 'text', 'name' => 'a']]);
        return $form->elements()->get($element['name'] ?? 'a');
    }

    private function _html(array $element, array $options = []): string {
        return Renderer::field($this->_element($element), $options);
    }

    public function testTheElementAlwaysHasALabel(): void {
        $element = $this->_element([]);
        $this->assertInstanceOf(Label::class, $element->label());
        $this->assertSame('', (string)$element->label());
        $this->assertTrue($element->label()->isEmpty());

        $element->label()->text('Name');
        $this->assertSame('Name', (string)$element->label());
        $this->assertSame($element, $element->label()->element());
    }

    public function testTheLabelOptionTakesATextAnArrayAClosureOrALabel(): void {
        $this->assertSame('Name', (string)$this->_element(['label' => 'Name'])->label());

        $label = $this->_element(['label' => ['text' => 'Name', 'suffix' => '(as on your ID)']])->label();
        $this->assertSame('Name', $label->text());
        $this->assertSame('(as on your ID)', $label->suffix());

        $label = $this->_element(['label' => fn($element) => 'Of ' . $element->name()])->label();
        $this->assertSame('Of a', $label->text(), 'The Closure gets the element');

        $given = new Label(['text' => 'Given']);
        $element = $this->_element(['label' => $given]);
        $this->assertSame($given, $element->label(), 'Injected as it is');
        $this->assertSame($element, $given->element());
    }

    public function testDotNotationSetsTheLabelsOptions(): void {
        $label = $this->_element(['label.text' => 'Email', 'label.suffix' => 'Professional'])->label();
        $this->assertSame('Email', $label->text());
        $this->assertSame('Professional', $label->suffix());
    }

    public function testATextLabelAndDottedKeysAreBothKept(): void {
        $label = $this->_element(['label' => 'Name', 'label.suffix' => '(optional)'])->label();
        $this->assertSame('Name', $label->text());
        $this->assertSame('(optional)', $label->suffix());

        $label = $this->_element(['label.suffix' => '(optional)', 'label' => 'Name'])->label();
        $this->assertSame('Name', $label->text(), 'In any order');
        $this->assertSame('(optional)', $label->suffix());

        $label = $this->_element(['label' => fn($element) => 'Of ' . $element->name(), 'label.suffix' => 'x'])->label();
        $this->assertSame('Of a', $label->text(), 'A Closure is the text too');
    }

    public function testADottedKeyWinsOverTheSameKeyOfALabelArray(): void {
        $label = $this->_element(['label' => ['text' => 'Name', 'suffix' => 'a'], 'label.suffix' => 'b'])->label();
        $this->assertSame('Name', $label->text());
        $this->assertSame('b', $label->suffix());
    }

    public function testFalseAndDottedKeysIsNoText(): void {
        $label = $this->_element(['label' => false, 'label.hidden' => true])->label();
        $this->assertTrue($label->isEmpty());
        $this->assertTrue($label->hidden());
    }

    public function testALabelObjectWithDottedKeysThrows(): void {
        $this->expectException(\Nata\Form\Exception\ElementConfigurationException::class);
        $this->_element(['label' => new Label(['text' => 'Name']), 'label.suffix' => 'x']);
    }

    public function testDottedAttributes(): void {
        $html = Renderer::control($this->_element(['attrs.class' => 'my-class', 'attrs.data-foo' => 'bar']));
        $this->assertStringContainsString('my-class', $html);
        $this->assertStringContainsString('data-foo="bar"', $html);
    }

    public function testTheSetterKeepsWorking(): void {
        $element = $this->_element([]);
        $this->assertSame($element, $element->label('Name'));
        $this->assertSame('Name', (string)$element->label());
    }

    public function testAnUnknownOptionThrows(): void {
        $this->expectException(FormException::class);
        new Label(['txt' => 'Name']);
    }

    public function testFalseIsNoLabel(): void {
        $html = $this->_html(['label' => false]);
        $this->assertStringNotContainsString('<label', $html);
    }

    public function testPrefixAndSuffixAreEscapedAroundTheText(): void {
        $html = $this->_html(['label' => ['text' => 'Price', 'prefix' => '1.', 'suffix' => '(<€>)']]);
        $this->assertStringContainsString('<span class="nata-label-prefix">1.</span> Price <span class="nata-label-suffix">(&lt;€&gt;)</span>', $html);
    }

    public function testTheLabelDecidesTheRequiredCue(): void {
        $html = $this->_html(['label' => ['text' => 'Name', 'required' => false], 'required' => true]);
        $this->assertStringNotContainsString('aria-hidden="true">*</span>', $html, 'No cue, though required');

        $html = $this->_html(['label' => ['text' => 'Name', 'required' => true]]);
        $this->assertStringContainsString('aria-hidden="true">*</span>', $html, 'Cue, though not required');

        $html = $this->_html(['label' => ['text' => 'Name', 'required' => true, 'cue' => '(req.)']]);
        $this->assertStringContainsString('aria-hidden="true">(req.)</span>', $html);
    }

    public function testRequiredLabelCueIsTheLabelsCue(): void {
        $element = $this->_element(['label' => 'Name', 'requiredLabelCue' => '!']);
        $this->assertSame('!', $element->label()->cue());
        $this->assertSame('!', $element->requiredLabelCue());
    }

    public function testTheThemeShowsTheOptionalCue(): void {
        Configure::write('Form.themes.opt', ['extends' => 'nata', 'optionalCue' => true]);
        Configure::write('Form.theme', 'opt');
        Theme::reset();

        $html = $this->_html(['label' => 'Name']);
        $this->assertStringContainsString('<span class="nata-label-optional">(optional)</span>', $html);

        $html = $this->_html(['label' => 'Name', 'required' => true]);
        $this->assertStringNotContainsString('(optional)', $html, 'Not on a required field');

        $html = $this->_html(['label' => ['text' => 'Name', 'optional' => false]]);
        $this->assertStringNotContainsString('(optional)', $html, 'The label says no');

        $html = $this->_html(['type' => 'checkbox', 'name' => 'news', 'label' => 'Newsletter', 'multiple' => false, 'options' => [1 => 'Subscribe']]);
        $this->assertStringNotContainsString('(optional)', $html, 'Not on a lone checkbox');

        $html = $this->_html(['type' => 'checkbox', 'name' => 'sensitive', 'label' => 'Sensitive data', 'options' => [1 => 'Has sensitive data']]);
        $this->assertStringNotContainsString('(optional)', $html, 'Not on a checkbox of one option that posts a list');

        $html = $this->_html(['type' => 'checkbox', 'name' => 'sensitive', 'label' => 'Sensitive data', 'options' => [1 => 'Has sensitive data'], 'widget' => 'toggle']);
        $this->assertStringNotContainsString('(optional)', $html, 'Nor as a switch');

        $html = $this->_html(['type' => 'checkbox', 'name' => 'days', 'label' => 'Days', 'options' => [1 => 'Mon', 2 => 'Tue']]);
        $this->assertStringContainsString('(optional)', $html, 'A list of checkboxes is optional');

        Configure::write('Form.themes.opt.groups', 'fieldset');
        Theme::reset();
        $html = $this->_html(['type' => 'checkbox', 'name' => 'sensitive', 'label' => 'Sensitive data', 'options' => [1 => 'Has sensitive data']]);
        $this->assertStringNotContainsString('(optional)', $html, 'Nor in a fieldset');
    }

    public function testTheLabelsOwnOptionalCue(): void {
        $html = $this->_html(['label' => ['text' => 'Name', 'optional' => '(if any)']]);
        $this->assertStringContainsString('>(if any)</span>', $html, 'Without the theme');
    }

    public function testAHiddenLabelIsForScreenReaders(): void {
        $html = $this->_html(['label' => ['text' => 'Search', 'hidden' => true]]);
        $this->assertMatchesRegularExpression('#<label for="f-a" class="[^"]*nata-sr-only[^"]*">Search</label>#', $html);
        $this->assertStringContainsString('<div class="nata-field-head">', $html, 'No margin of the theme');
    }

    public function testTheLabelsIdAndClass(): void {
        $html = $this->_html(['label' => ['text' => 'Name', 'id' => 'name-label', 'class' => 'uppercase']]);
        $this->assertMatchesRegularExpression('#<label for="f-a" id="name-label" class="[^"]*uppercase"#', $html);

        $html = $this->_html(['type' => 'radio', 'name' => 'r', 'options' => ['a' => 'A'], 'label' => ['text' => 'Pick', 'id' => 'pick']]);
        $this->assertStringContainsString('aria-labelledby="pick"', $html, 'The group is named by that id');
    }

    public function testTheTooltipIsTheLabels(): void {
        $element = $this->_element(['label' => 'Name', 'tooltip' => 'Help']);
        $this->assertSame('Help', $element->label()->tooltip()->content());
        $this->assertSame($element->label()->tooltip(), $element->tooltip());

        $element->label()->tooltip('Other');
        $this->assertStringContainsString('>Other</span>', Renderer::field($element));
    }

    public function testTheRendersLabelChangesOnlyTheText(): void {
        $html = $this->_html(['label' => ['text' => 'Name', 'suffix' => 'x']], ['label' => 'Other']);
        $this->assertStringContainsString('Other <span class="nata-label-suffix">x</span>', $html);
    }

    public function testErrorMessagesUseTheText(): void {
        $element = $this->_element(['label' => 'Code', 'validate' => ['minLength' => 5]]);
        $form = new Form(['form' => 'f', 'action' => '/t', 'submittedData' => ['a' => 'ab', 'other' => 'x']]);
        $form->elements()->loadAll([['type' => 'text', 'name' => 'a', 'label' => 'Code', 'minLength' => 5]]);
        $this->assertFalse($form->isValid());
        $this->assertStringContainsString('Code', (string)$form->elements()->get('a')->error());
    }

}
