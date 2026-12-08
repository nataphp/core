<?php
/**
 * parse turns the submitted value (UI) into the model's, before the
 * validation; format turns the model's value into the UI's. Both are the
 * element type's own (_parseValue(), _formatValue()) and then an optional
 * callback.
 */

namespace Nata\Test\Form;

use FormException;
use Nata\Form\Form;
use PHPUnit\Framework\TestCase;

class ParseFormatTest extends TestCase {

    private const EUROS = [
        'type' => 'number',
        'name' => 'price',
        'decimals' => 2,
        'decimalPoint' => ',',
        'thousandsSeparator' => '.',
        'min' => 100,
    ];

/**
 * Euros (UI) to cents (model) and back. The number's own parse reads
 * "1.234,5" as 1234.5; the callback makes it cents.
 *
 * @return array Element configuration
 */
    private function _euros(array $config = []): array {
        return $config + [
            'parse' => fn($euros) => is_float($euros) || is_int($euros) ? (int)round($euros * 100) : $euros,
            'format' => fn($cents) => number_format($cents / 100, 2, ',', '.'),
        ] + self::EUROS;
    }

    private function _form(array $element, ?array $submitted, ?array $model = null): array {
        // Not submitted: nothing posted
        $config = ['form' => 'test', 'action' => '/test', 'data' => $model, 'submittedData' => $submitted === null ? [] : $submitted + ['other' => 'x']];
        $form = new Form($config);
        $form->elements()->loadAll([$element]);
        return [$form, $form->elements()->get($element['name'])];
    }

    public function testParseRunsBeforeTheValidationAndTheModelGetsItsResult(): void {
        [$form, $field] = $this->_form($this->_euros(), ['price' => '12,50']);

        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame(1250, $field->data()->request());
        $this->assertSame(1250, $form->data('price'));
    }

    public function testANumberIsReadInItsSeparatorsOnce(): void {
        $element = ['type' => 'number', 'name' => 'n', 'decimals' => 1, 'decimalPoint' => ',', 'thousandsSeparator' => '.'];
        [$form, $field] = $this->_form($element, ['n' => '1.234,5']);

        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame(1234.5, $field->data()->request(), 'Not 12345: the number is not read again');
    }

    public function testTheValidationChecksTheParsedValue(): void {
        [$form, $field] = $this->_form($this->_euros(), ['price' => '0,50']);

        $this->assertFalse($form->isValid(), '50 cents is under the minimum of 100');
        $this->assertNotEmpty($field->error());
    }

    public function testAValueParseCannotReadIsRefusedByTheValidation(): void {
        [$form, $field] = $this->_form($this->_euros(), ['price' => 'cheap']);

        $this->assertFalse($form->isValid());
        $this->assertSame('cheap', $field->value(), 'Shown again as typed, next to its error');
    }

    public function testAnInvalidValueIsShownAsTyped(): void {
        $element = [
            'type' => 'text',
            'name' => 'code',
            'maxLength' => 3,
            'parse' => fn($value) => strtoupper(trim($value)),
        ];
        [$form, $field] = $this->_form($element, ['code' => ' abcd ']);

        $this->assertFalse($form->isValid());
        $this->assertSame(' abcd ', $field->value());
    }

    public function testAValidValueIsShownParsedAndFormatted(): void {
        [$form, $field] = $this->_form($this->_euros(), ['price' => '12,5']);

        $this->assertTrue($form->isValid());
        $this->assertSame('12,50', $field->value());
    }

    public function testFormatRunsOnTheModelValue(): void {
        [, $field] = $this->_form($this->_euros(), null, ['price' => 1250]);

        $this->assertSame('12,50', $field->value());
    }

    public function testFormatRunsOnTheDefaultValueButNotOnNull(): void {
        [, $field] = $this->_form($this->_euros(['value' => 300]), null);
        $this->assertSame('3,00', $field->value());

        $calls = 0;
        [, $field] = $this->_form($this->_euros(['format' => function ($value) use (&$calls) {
            $calls++;
            return $value;
        }]), null);
        $this->assertNull($field->value());
        $this->assertSame(0, $calls);
    }

    public function testParseIsNotCalledForAnEmptyValue(): void {
        $calls = 0;
        $element = ['type' => 'text', 'name' => 'note', 'parse' => function ($value) use (&$calls) {
            $calls++;
            return $value;
        }];
        [$form] = $this->_form($element, ['note' => '']);

        $this->assertTrue($form->isValid());
        $this->assertSame(0, $calls);
    }

    public function testParseRunsOnce(): void {
        $calls = 0;
        $element = ['type' => 'text', 'name' => 'note', 'parse' => function ($value) use (&$calls) {
            $calls++;
            return $value . '!';
        }];
        [$form, $field] = $this->_form($element, ['note' => 'hi']);

        $form->isValid();
        $field->isValid();
        $field->value();
        $this->assertSame(1, $calls);
        $this->assertSame('hi!', $field->data()->request());
    }

    public function testTheCallbacksReceiveTheElement(): void {
        $seen = null;
        $element = ['type' => 'text', 'name' => 'note', 'parse' => function ($value, $element) use (&$seen) {
            $seen = $element->name();
            return $value;
        }];
        [$form] = $this->_form($element, ['note' => 'hi']);

        $form->isValid();
        $this->assertSame('note', $seen);
    }

    public function testTheTypesParseRunsBeforeTheCallback(): void {
        $element = ['type' => 'url', 'name' => 'site', 'parse' => fn($value) => $value . '/'];
        [$form, $field] = $this->_form($element, ['site' => 'example.com']);

        $this->assertTrue($form->isValid());
        $this->assertSame('http://example.com/', $field->data()->request());
    }

    public function testADisabledFieldIsNotParsed(): void {
        $element = ['type' => 'text', 'name' => 'note', 'disabled' => true, 'parse' => fn() => 'parsed'];
        [$form, $field] = $this->_form($element, ['note' => 'posted']);

        $form->isValid();
        $this->assertNotSame('parsed', $field->data()->request());
    }

    public function testFormTakesACallableNotADateFormat(): void {
        $this->expectException(FormException::class);
        $this->expectExceptionMessage('dateFormat');
        $this->_form(['type' => 'date', 'name' => 'day', 'format' => 'd/m/Y'], null);
    }

    public function testParseTakesACallable(): void {
        $this->expectException(FormException::class);
        $this->_form(['type' => 'text', 'name' => 'note', 'parse' => 'no such function'], null);
    }

/**
 * The element types' own parse and format (what was done in _valid(),
 * initialize() and beforeRender()).
 */
    public function testEmailWithAHostParsesTheAccountAndFormatsTheEmail(): void {
        [$form, $field] = $this->_form(['type' => 'email', 'name' => 'mail', 'host' => 'example.pt'], ['mail' => 'ana']);
        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame('ana@example.pt', $field->data()->request());
        $this->assertSame('ana', $field->value());

        [, $field] = $this->_form(['type' => 'email', 'name' => 'mail', 'host' => 'example.pt'], null, ['mail' => 'rui@example.pt']);
        $this->assertSame('rui', $field->value());
    }

    public function testPhoneParsesWithoutSpaces(): void {
        [$form, $field] = $this->_form(['type' => 'phone', 'name' => 'tel'], ['tel' => '912 345 678']);
        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame('912345678', $field->data()->request());
    }

    public function testFiscalIdParsesANumber(): void {
        [$form, $field] = $this->_form(['type' => 'fiscalId', 'name' => 'nif', 'country' => 'pt'], ['nif' => '123456789']);
        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame(123456789, $field->data()->request());
    }

    public function testDateFormatsTheModelInTheDateFormat(): void {
        [, $field] = $this->_form(['type' => 'date', 'name' => 'day', 'dateFormat' => 'd/m/Y'], null, ['day' => '2026-12-08']);
        $this->assertSame('08/12/2026', $field->value());

        // A value of the date format is not read again as m/d
        [$form, $field] = $this->_form(['type' => 'date', 'name' => 'day', 'dateFormat' => 'd/m/Y'], ['day' => '08/12/2026']);
        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame('08/12/2026', $field->value());
    }

    public function testDatetimeParsesATime(): void {
        [$form, $field] = $this->_form(['type' => 'datetime', 'name' => 'at'], ['at' => '2026-12-08 10:30']);
        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertInstanceOf(\Nata\I18n\Time::class, $field->data()->request());
        $this->assertSame('2026-12-08 10:30', $field->value());

        [$form, $field] = $this->_form(['type' => 'datetime', 'name' => 'at'], ['at' => 'soon']);
        $this->assertFalse($form->isValid());
        $this->assertSame('soon', $field->value());
    }

    public function testTimeFormatsTheModelAndKeepsAnEmptyValue(): void {
        [, $field] = $this->_form(['type' => 'time', 'name' => 'at'], null, ['at' => '09:05:00']);
        $this->assertSame('09:05', $field->value());

        [, $field] = $this->_form(['type' => 'time', 'name' => 'at'], null, ['at' => '']);
        $this->assertSame('', $field->value(), 'Not 00:00');
    }

    public function testAutocompleteParsesItsListAndFormatsIt(): void {
        $element = ['type' => 'autocomplete', 'name' => 'tags', 'multiple' => true];
        [$form, $field] = $this->_form($element, ['tags' => 'a,b']);
        $this->assertTrue($form->isValid(), (string)$field->error());
        $this->assertSame(['a', 'b'], $field->data()->request());
        $this->assertSame('a,b', $field->value());

        [, $field] = $this->_form($element, null, ['tags' => ['c', 'd']]);
        $this->assertSame('c,d', $field->value());
    }

    public function testAutocompleteValueValidationGivesTheError(): void {
        $element = ['type' => 'autocomplete', 'name' => 'tags', 'multiple' => true, 'valueValidation' => fn($value) => $value !== 'x'];
        [$form, $field] = $this->_form($element, ['tags' => 'a,x']);
        $this->assertFalse($form->isValid());
        $this->assertStringContainsString('"x"', (string)$field->error());
    }

    public function testA2xValidIsRefused(): void {
        $this->expectException(FormException::class);
        $this->expectExceptionMessage('_validate');
        new LegacyValidElement(new Form(['form' => 'test', 'action' => '/test', 'submittedData' => []]), ['name' => 'old']);
    }

    public function testTheDateFormatIsDateFormat(): void {
        [$form, $field] = $this->_form(['type' => 'date', 'name' => 'day', 'dateFormat' => 'd/m/Y'], ['day' => '08/12/2026']);

        $this->assertSame('d/m/Y', $field->dateFormat());
        $this->assertTrue($form->isValid(), (string)$field->error());

        [, $field] = $this->_form(['type' => 'month', 'name' => 'month', 'dateFormat' => 'm/Y'], null);
        $this->assertSame('m/Y', $field->dateFormat());
    }

}

/**
 * An element of an app written for 2.x.
 */
class LegacyValidElement extends \Nata\Form\Element\Text {

    protected function _valid($data) {
        return true;
    }

}
