<?php
/**
 * Date, datetime and time fields as the browser's own inputs (no picker):
 * the theme's or the element's `datePicker` false. The markup has the value,
 * min and max in the browser's format; the app keeps its date format.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\Theme;
use PHPUnit\Framework\TestCase;

class NativeDateTest extends TestCase {

    private $_theme;

    protected function setUp(): void {
        $this->_theme = Configure::read('Form.theme');
        Configure::write('Form.themes.nativeDates', ['extends' => 'nata', 'datePicker' => false]);
        Theme::reset();
    }

    protected function tearDown(): void {
        Configure::write('Form.theme', $this->_theme);
        Configure::delete('Form.themes.nativeDates');
        Theme::reset();
    }

    private function _form(array $element, ?array $submitted, ?array $model = null): array {
        $config = ['form' => 'test', 'action' => '/test', 'data' => $model, 'submittedData' => $submitted === null ? [] : $submitted + ['other' => 'x']];
        $form = new Form($config);
        $form->elements()->loadAll([$element]);
        return [$form, $form->elements()->get($element['name'])];
    }

    private function _native(): void {
        Configure::write('Form.theme', 'nativeDates');
    }

    private function _attr(string $html, string $name): ?string {
        return preg_match('/\s' . $name . '="([^"]*)"/', $html, $m) ? $m[1] : null;
    }

    public function testTheThemeTurnsThePickerOff(): void {
        $this->assertTrue(Theme::get('nata')->datePicker());
        $this->assertFalse(Theme::get('nativeDates')->datePicker());
    }

    public function testADateIsTheBrowsersInputWithItsFormat(): void {
        $this->_native();
        [, $field] = $this->_form(['type' => 'date', 'name' => 'day', 'dateFormat' => 'd/m/Y', 'minDate' => '2026-01-01', 'maxDate' => '2026-12-31'], null, ['day' => '2026-12-08']);
        $html = $field->control();

        $this->assertSame('date', $this->_attr($html, 'type'));
        $this->assertSame('2026-12-08', $this->_attr($html, 'value'));
        $this->assertSame('2026-01-01', $this->_attr($html, 'min'));
        $this->assertSame('2026-12-31', $this->_attr($html, 'max'));
        $this->assertStringNotContainsString('form-datetimepicker', $html);
        $this->assertStringNotContainsString('data-', $html);
        $this->assertSame('08/12/2026', $field->value(), 'The app keeps its date format');
    }

    public function testADatetimeIsDatetimeLocal(): void {
        $this->_native();
        [, $field] = $this->_form(['type' => 'datetime', 'name' => 'at'], null, ['at' => '2026-12-08 10:30:00']);
        $html = $field->control();

        $this->assertSame('datetime-local', $this->_attr($html, 'type'));
        $this->assertSame('2026-12-08T10:30', $this->_attr($html, 'value'));
        $this->assertStringNotContainsString('form-datetimepicker', $html);
    }

    public function testATimeHasItsMinAndMax(): void {
        $this->_native();
        [, $field] = $this->_form(['type' => 'time', 'name' => 'at', 'minTime' => '8:00', 'maxTime' => '18:30'], null, ['at' => '09:05:00']);
        $html = $field->control();

        $this->assertSame('time', $this->_attr($html, 'type'));
        $this->assertSame('09:05', $this->_attr($html, 'value'));
        $this->assertSame('08:00', $this->_attr($html, 'min'));
        $this->assertSame('18:30', $this->_attr($html, 'max'));
    }

    public function testTheElementWinsOverTheTheme(): void {
        $this->_native();
        [, $field] = $this->_form(['type' => 'date', 'name' => 'day', 'datePicker' => true], null);
        $this->assertStringContainsString('form-datetimepicker', $field->control());

        Configure::write('Form.theme', 'nata');
        [, $field] = $this->_form(['type' => 'date', 'name' => 'day', 'dateFormat' => 'd/m/Y', 'datePicker' => false], null, ['day' => '2026-12-08']);
        $html = $field->control();
        $this->assertStringNotContainsString('form-datetimepicker', $html);
        $this->assertSame('2026-12-08', $this->_attr($html, 'value'));
    }

    public function testTheBrowsersValuesAreRead(): void {
        $this->_native();
        [$form, $field] = $this->_form(['type' => 'date', 'name' => 'day', 'dateFormat' => 'd/m/Y'], ['day' => '2026-12-08']);
        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame('08/12/2026', $field->value());
        $this->assertSame('2026-12-08', $this->_attr($field->control(), 'value'));

        [$form, $field] = $this->_form(['type' => 'datetime', 'name' => 'at'], ['at' => '2026-12-08T10:30']);
        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame('2026-12-08T10:30', $this->_attr($field->control(), 'value'));

        [$form, $field] = $this->_form(['type' => 'time', 'name' => 'at'], ['at' => '09:05']);
        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame('09:05', $this->_attr($field->control(), 'value'));
    }

    public function testARefusedValueIsShownAsTyped(): void {
        $this->_native();
        [$form, $field] = $this->_form(['type' => 'date', 'name' => 'day', 'dateFormat' => 'd/m/Y'], ['day' => 'soon']);
        $this->assertFalse($form->isValid());
        $this->assertSame('soon', $this->_attr($field->control(), 'value'));
    }

    public function testThePickersMinimumDateIsTheMinDate(): void {
        [, $field] = $this->_form(['type' => 'date', 'name' => 'day', 'dateFormat' => 'd/m/Y', 'minDate' => '2026-01-01', 'maxDate' => '2026-12-31'], null);
        $html = $field->control();
        $this->assertSame('01/01/2026', $this->_attr($html, 'data-min-date'), 'Not today');
        $this->assertSame('31/12/2026', $this->_attr($html, 'data-max-date'));
    }

    public function testATimeHasNoFormatAttribute(): void {
        [, $field] = $this->_form(['type' => 'time', 'name' => 'at'], null);
        $this->assertNull($this->_attr($field->control(), 'format'));
    }

}
