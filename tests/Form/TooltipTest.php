<?php
/**
 * The core's tooltip: a button next to the label (never inside a <label>),
 * a bubble with role="tooltip" that describes the control too, and no
 * classes of a CSS framework of its own.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\Renderer;
use Nata\Form\Theme;
use PHPUnit\Framework\TestCase;

class TooltipTest extends TestCase {

    private $_theme;

    protected function setUp(): void {
        $this->_theme = Configure::read('Form.theme');
    }

    protected function tearDown(): void {
        Configure::write('Form.theme', $this->_theme);
        Theme::reset();
    }

    private function _field(array $element, string $theme = 'nata', array $options = []): string {
        Configure::write('Form.theme', $theme);
        Theme::reset();
        $form = new Form(['form' => 'f', 'action' => '/t', 'submittedData' => []]);
        $form->elements()->loadAll([$element + ['type' => 'text', 'name' => 'a']]);
        return Renderer::field($form->elements()->get($element['name'] ?? 'a'), $options);
    }

    public static function themes(): array {
        return [['nata'], ['daisyui']];
    }

    /**
     * @dataProvider themes
     */
    public function testTheButtonIsNextToTheLabel(string $theme): void {
        $html = $this->_field(['label' => 'Name', 'tooltip' => 'Your full name'], $theme);

        $this->assertStringContainsString('class="nata-field-head', $html);
        $this->assertMatchesRegularExpression('#</label>\s*<span class="nata-tooltip">#', $html, 'After the label, not inside it');
        $this->assertStringContainsString('<button type="button" class="nata-tooltip-button', $html);
        $this->assertStringContainsString('aria-describedby="f-a-tooltip"', $html);
        $this->assertStringContainsString('<span id="f-a-tooltip" class="nata-tooltip-bubble" role="tooltip"', $html);
        $this->assertStringContainsString('>Your full name</span>', $html);
        $this->assertStringNotContainsString('group/tip', $html, 'No Tailwind tooltip');
        $this->assertStringNotContainsString('data-tip', $html, 'No daisyUI tooltip');
    }

    public function testTheControlIsDescribedByTheTooltip(): void {
        $html = $this->_field(['label' => 'Name', 'tooltip' => 'Your full name', 'description' => 'As on your ID']);
        $this->assertMatchesRegularExpression('#<input[^>]+aria-describedby="f-a-description f-a-tooltip f-a-error"#', $html);
    }

    /**
     * @dataProvider themes
     */
    public function testAFieldWithoutALabelKeepsItsTooltip(string $theme): void {
        $html = $this->_field(['tooltip' => 'Help'], $theme);
        $this->assertStringContainsString('role="tooltip"', $html);
        $this->assertStringNotContainsString('<label', $html);

        $html = $this->_field(['label' => 'Name', 'tooltip' => 'Help'], $theme, ['label' => 'placeholder']);
        $this->assertStringContainsString('role="tooltip"', $html);
    }

    public function testTheTextIsEscaped(): void {
        $html = $this->_field(['label' => 'Name', 'tooltip' => 'A <b>bold</b> hint']);
        $this->assertStringContainsString('A &lt;b&gt;bold&lt;/b&gt; hint', $html);
    }

    public function testAClosureSetsTheTooltip(): void {
        $html = $this->_field(['label' => 'Name', 'tooltip' => function ($tooltip) { $tooltip->content('From a closure'); }]);
        $this->assertStringContainsString('>From a closure</span>', $html);
    }

    /**
     * @dataProvider themes
     */
    public function testInAFieldsetTheButtonIsInTheLegend(string $theme): void {
        Configure::write('Form.themes.fs', ['extends' => $theme, 'groups' => 'fieldset']);
        $html = $this->_field(['type' => 'radio', 'name' => 'r', 'label' => 'Pick', 'options' => ['a' => 'A', 'b' => 'B'], 'tooltip' => 'One only'], 'fs');
        Configure::delete('Form.themes.fs');

        $this->assertMatchesRegularExpression('#<fieldset[^>]*><legend[^>]*>.*<span class="nata-tooltip">.*</legend>#s', $html);
    }

    public function testNoTooltipNoHeadButTheLabel(): void {
        $html = $this->_field(['label' => 'Name']);
        $this->assertStringNotContainsString('nata-tooltip', $html);
        $this->assertStringContainsString('<label for="f-a"', $html);
    }

    public function testTheThemeAddsItsClasses(): void {
        Configure::write('Form.themes.tt', ['extends' => 'nata', 'classes' => ['tooltip.button' => 'my-button', 'tooltip.bubble' => 'my-bubble']]);
        $html = $this->_field(['label' => 'Name', 'tooltip' => 'Help'], 'tt');
        Configure::delete('Form.themes.tt');

        $this->assertStringContainsString('class="nata-tooltip-button my-button"', $html);
        $this->assertStringContainsString('class="nata-tooltip-bubble my-bubble"', $html);
    }

}
