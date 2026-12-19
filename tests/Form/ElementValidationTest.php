<?php
/**
 * The form is the app's gatekeeper: every element type, with every rule it
 * has, against valid values, invalid values, limits and hostile input. A
 * value a user can post must never throw (a 500): it is valid or it has an
 * error message.
 */

namespace Nata\Test\Form;

use Nata\Form\Form;
use Nata\I18n\I18n;
use Nata\Form\OptionRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;

class ElementValidationTest extends TestCase {

    private $_valueAsKey;

    protected function setUp(): void {
        $this->_valueAsKey = OptionRegistry::valueAsKey();
        OptionRegistry::valueAsKey(true);
    }

    protected function tearDown(): void {
        OptionRegistry::valueAsKey($this->_valueAsKey);
    }

/**
 * Validate one posted value with one element.
 *
 * @param array $element Element configuration (without name)
 * @param mixed $value Posted value
 * @return array [valid, error, element]
 */
    private function _validate(array $element, $value): array {
        $form = new Form(['form' => 'test', 'submittedData' => ['f' => $value, 'other' => 'x'], 'action' => '/test']);
        $form->elements()->loadAll([['name' => 'f'] + $element]);
        $field = $form->elements()->get('f');
        $valid = $field->isValid();
        return [$valid, $field->error(), $field];
    }

    public static function cases(): array {
        $options = ['options' => [1 => 'A', 2 => 'B']];
        $hostile = ['<script>alert(1)</script>', "a\0b", str_repeat('x', 100000), ['a' => ['b' => 'c']]];

        $cases = [
            // Text
            'text valid' => [['type' => 'text'], 'abc', true],
            'text empty, not required' => [['type' => 'text'], '', true],
            'text empty, required' => [['type' => 'text', 'required' => true], '', false],
            'text space, required' => [['type' => 'text', 'required' => true], ' ', false],
            'text array' => [['type' => 'text'], ['a'], false],
            'text minLength under' => [['type' => 'text', 'minLength' => 3], 'ab', false],
            'text minLength at' => [['type' => 'text', 'minLength' => 3], 'abc', true],
            'text maxLength over' => [['type' => 'text', 'maxLength' => 3], 'abcd', false],
            'text maxLength at, multibyte' => [['type' => 'text', 'maxLength' => 3], 'ção', true],
            'text length exact' => [['type' => 'text', 'length' => 4], '1234', true],
            'text length short' => [['type' => 'text', 'length' => 4], '123', false],
            'text between in' => [['type' => 'text', 'between' => [2, 4]], 'abc', true],
            'text between out' => [['type' => 'text', 'between' => [2, 4]], 'abcde', false],
            'text match ok' => [['type' => 'text', 'match' => '/^\d+$/'], '123', true],
            'text match fails' => [['type' => 'text', 'match' => '/^\d+$/'], '12a', false],
            'text translated values' => [['type' => 'text', 'translate' => true, 'maxLength' => 3], ['pt' => 'abc', 'en' => 'abcd'], false],

            // Email
            'email valid' => [['type' => 'email'], 'ana@example.pt', true],
            'email invalid' => [['type' => 'email'], 'ana@', false],
            'email spaces' => [['type' => 'email'], 'ana @example.pt', false],
            'email array' => [['type' => 'email'], ['ana@example.pt'], false],
            'email multiple valid' => [['type' => 'email', 'multiple' => true], ['ana@example.pt', 'rui@example.pt'], true],
            'email multiple one invalid' => [['type' => 'email', 'multiple' => true], ['ana@example.pt', 'nope'], false],

            // Url
            'url full' => [['type' => 'url'], 'https://example.com/a?b=1', true],
            'url without scheme' => [['type' => 'url'], 'example.com', true],
            'url host starting with http' => [['type' => 'url'], 'httpbin.org', true],
            'url javascript' => [['type' => 'url'], 'javascript:alert(1)', false],
            'url text' => [['type' => 'url'], 'not a url', false],
            'url array' => [['type' => 'url'], ['https://example.com'], false],
            'url data' => [['type' => 'url'], 'data:text/html,<script>alert(1)</script>', false],
            'url javascript, two slashes' => [['type' => 'url'], 'javascript://example.com/%0Aalert(1)', false],
            'url multiple' => [['type' => 'url', 'multiple' => true], ['example.com', 'https://example.pt'], true],
            'url multiple one invalid' => [['type' => 'url', 'multiple' => true], ['example.com', 'not a url'], false],

            // Number
            'number integer' => [['type' => 'number'], '42', true],
            'number negative' => [['type' => 'number'], '-3', true],
            'number fraction without decimals' => [['type' => 'number'], '4.5', false],
            'number text' => [['type' => 'number'], 'abc', false],
            'number min under' => [['type' => 'number', 'min' => 1], '0', false],
            'number min zero' => [['type' => 'number', 'min' => 0], '-1', false],
            'number max over' => [['type' => 'number', 'max' => 10], '11', false],
            'number max at' => [['type' => 'number', 'max' => 10], '10', true],
            'number decimals' => [['type' => 'number', 'decimals' => 2], '4.25', true],
            'number array' => [['type' => 'number'], ['1'], false],
            'number required empty' => [['type' => 'number', 'required' => true], '', false],
            'number zero required' => [['type' => 'number', 'required' => true], '0', true],

            // Decimal
            'decimal valid' => [['type' => 'decimal'], '12.5', true],
            'decimal text' => [['type' => 'decimal'], '12,5x', false],
            'decimal array' => [['type' => 'decimal'], ['1.5'], false],

            // Range
            'range valid' => [['type' => 'range', 'min' => 0, 'max' => 10], '5', true],
            'range array' => [['type' => 'range'], ['5'], false],
            'range over max' => [['type' => 'range', 'min' => 0, 'max' => 10], '11', false],
            'range under min' => [['type' => 'range', 'min' => 5, 'max' => 10], '4', false],
            'range min zero kept' => [['type' => 'range', 'min' => 0, 'max' => 10], '-1', false],
            'range text' => [['type' => 'range'], 'abc', false],
            'range browser default max' => [['type' => 'range'], '101', false],

            // Week
            'week valid' => [['type' => 'week'], '2026-W49', true],
            'week 53 of a long year' => [['type' => 'week'], '2026-W53', true],
            'week 53 of a short year' => [['type' => 'week'], '2027-W53', false],
            'week zero' => [['type' => 'week'], '2026-W00', false],
            'week text' => [['type' => 'week'], 'next week', false],
            'week array' => [['type' => 'week'], ['2026-W49'], false],

            // Rating
            'rating valid' => [['type' => 'rating'], '4', true],
            'rating half' => [['type' => 'rating'], '3.5', true],
            'rating half, full stars' => [['type' => 'rating', 'fullStar' => true], '3.5', false],
            'rating over 5' => [['type' => 'rating'], '6', false],
            'rating negative' => [['type' => 'rating'], '-1', false],
            'rating text' => [['type' => 'rating'], 'five', false],

            // Date
            'date valid' => [['type' => 'date'], '2026-12-08', true],
            'date impossible' => [['type' => 'date'], '2026-02-30', false],
            'date impossible, localized' => [['type' => 'date'], '31/31/2026', false],
            'date text' => [['type' => 'date'], 'tomorrow', false],
            'date before minDate' => [['type' => 'date', 'minDate' => '2026-01-01'], '2025-12-31', false],
            'date after maxDate' => [['type' => 'date', 'maxDate' => '2026-12-31'], '2027-01-01', false],
            'date within' => [['type' => 'date', 'minDate' => '2026-01-01', 'maxDate' => '2026-12-31'], '2026-06-15', true],
            'date array' => [['type' => 'date'], ['2026-12-08'], false],

            // Datetime
            'datetime valid' => [['type' => 'datetime'], '2026-12-08 10:30', true],
            'datetime text' => [['type' => 'datetime'], 'soon', false],
            'datetime array' => [['type' => 'datetime'], ['2026-12-08 10:30'], false],

            // Time
            'time valid' => [['type' => 'time'], '10:30', true],
            'time impossible' => [['type' => 'time'], '25:00', false],
            'time array' => [['type' => 'time'], ['10:30'], false],

            // Month
            'month valid' => [['type' => 'month'], '2026-12', true],
            'month impossible' => [['type' => 'month'], '2026-13', false],
            'month array' => [['type' => 'month'], ['2026-12'], false],

            // Color
            'color long' => [['type' => 'color'], '#a1B2c3', true],
            'color short' => [['type' => 'color'], '#fff', true],
            'color without #' => [['type' => 'color'], 'A1b2C3', true],
            'color name' => [['type' => 'color'], 'red', false],
            'color bad hex' => [['type' => 'color'], '#ggg', false],
            'color array' => [['type' => 'color'], ['#fff'], false],

            // Phone
            'phone valid' => [['type' => 'phone'], '912345678', true],
            'phone spaces' => [['type' => 'phone'], '912 345 678', true],
            'phone text' => [['type' => 'phone'], 'call me', false],
            'phone array' => [['type' => 'phone'], ['912345678'], false],

            // Postal (pt by default)
            'postal pt valid' => [['type' => 'postal'], '1000-001', true],
            'postal pt invalid' => [['type' => 'postal'], '1000', false],
            'postal array' => [['type' => 'postal'], ['1000-001'], false],

            // Fiscal ID (pt by default)
            'fiscal id valid' => [['type' => 'fiscalId'], '123456789', true],
            'fiscal id wrong check digit' => [['type' => 'fiscalId'], '123456780', false],
            'fiscal id text' => [['type' => 'fiscalId'], 'abc', false],
            'fiscal id short' => [['type' => 'fiscalId'], '12345', false],
            'fiscal id array' => [['type' => 'fiscalId'], ['123456789'], false],

            // Name
            'name valid' => [['type' => 'name'], 'José da Silva-Pereira', true],
            'name digits' => [['type' => 'name'], 'R2D2', false],
            'name html' => [['type' => 'name'], '<b>Ana</b>', false],

            // Password
            'password rules ok' => [['type' => 'password', 'uppercase' => true, 'number' => true], 'Abcdef1', true],
            'password no uppercase' => [['type' => 'password', 'uppercase' => true], 'abcdef1', false],
            'password no number' => [['type' => 'password', 'number' => true], 'Abcdef', false],
            'password no special' => [['type' => 'password', 'specialChars' => true], 'Abcdef1', false],
            'password special' => [['type' => 'password', 'specialChars' => true], 'Abc!def1', true],
            'password minLength' => [['type' => 'password', 'minLength' => 8], 'Abc1', false],
            'password array' => [['type' => 'password'], ['Abcdef1'], false],

            // Textarea
            'textarea valid' => [['type' => 'textarea'], "line 1\nline 2", true],
            'textarea url not allowed' => [['type' => 'textarea', 'allowUrls' => false], 'see https://spam.example', false],
            'textarea url allowed' => [['type' => 'textarea'], 'see https://example.com', true],
            'textarea maxLength over' => [['type' => 'textarea', 'maxLength' => 5], 'abcdef', false],
            'textarea array' => [['type' => 'textarea'], ['a'], false],

            // Select
            'select option' => [['type' => 'select'] + $options, '1', true],
            'select not an option' => [['type' => 'select'] + $options, '3', false],
            'select required empty' => [['type' => 'select', 'required' => true] + $options, '', false],
            'select free value allowed' => [['type' => 'select', 'onlyOptions' => false] + $options, '3', true],
            'select multiple options' => [['type' => 'select', 'multiple' => true] + $options, ['1', '2'], true],
            'select multiple one not an option' => [['type' => 'select', 'multiple' => true] + $options, ['1', '9'], false],
            'select nested array' => [['type' => 'select', 'multiple' => true] + $options, [['1']], false],
            'select single array' => [['type' => 'select'] + $options, ['1'], false],
            'select multiple scalar' => [['type' => 'select', 'multiple' => true] + $options, '1', true],

            // Radio
            'radio option' => [['type' => 'radio'] + $options, '2', true],
            'radio not an option' => [['type' => 'radio'] + $options, '7', false],
            'radio required empty' => [['type' => 'radio', 'required' => true] + $options, '', false],
            'radio array' => [['type' => 'radio'] + $options, ['1'], false],

            // Checkbox
            'checkbox single checked' => [['type' => 'checkbox', 'multiple' => false, 'options' => [1 => 'Yes']], '1', true],
            'checkbox single unchecked, required' => [['type' => 'checkbox', 'multiple' => false, 'required' => true, 'options' => [1 => 'Yes']], '0', false],
            'checkbox single forged value' => [['type' => 'checkbox', 'multiple' => false, 'options' => [1 => 'Yes']], '5', false],
            'checkbox list' => [['type' => 'checkbox', 'multiple' => true] + $options, ['1', '2'], true],
            'checkbox list forged value' => [['type' => 'checkbox', 'multiple' => true] + $options, ['1', '5'], false],
            'checkbox list required empty' => [['type' => 'checkbox', 'multiple' => true, 'required' => true] + $options, [''], false],

            // Year
            'year in range' => [['type' => 'year', 'start' => 2000, 'end' => 2030], '2010', true],
            'year before start' => [['type' => 'year', 'start' => 2000, 'end' => 2030], '1999', false],
            'year text' => [['type' => 'year', 'start' => 2000, 'end' => 2030], '20x0', false],

            // Location
            'location valid' => [['type' => 'location'], '38.7223,-9.1393', true],
            'location without comma' => [['type' => 'location'], '38.7223', false],
            'location text' => [['type' => 'location'], 'a,b', false],
            'location latitude out of range' => [['type' => 'location'], '91,10', false],
            'location longitude out of range' => [['type' => 'location'], '10,181', false],
            'location array' => [['type' => 'location'], ['38.7,-9.1'], false],
            'location three parts' => [['type' => 'location'], '38.7,-9.1,5', false],
            'location limits' => [['type' => 'location'], '-90,180', true],

            // Search, hidden
            'search valid' => [['type' => 'search'], 'term', true],
            'search array' => [['type' => 'search'], ['term'], false],
            'hidden value' => [['type' => 'hidden'], 'x', true],
            'hidden array' => [['type' => 'hidden'], ['x'], false],
            'hidden multiple' => [['type' => 'hidden', 'multiple' => true], ['x', 'y'], true],
            'number multiple is still one value' => [['type' => 'number', 'multiple' => true], ['1', '2'], false],
        ];

        // Hostile input: valid or invalid, but never an exception
        foreach (['text', 'email', 'url', 'number', 'decimal', 'date', 'datetime', 'time', 'month', 'color', 'phone', 'postal', 'fiscalId', 'name', 'password', 'textarea', 'location', 'search', 'hidden', 'range', 'week', 'rating'] as $type) {
            foreach ($hostile as $i => $value) {
                $cases["$type hostile $i"] = [['type' => $type], $value, null];
            }
        }
        foreach (['select', 'radio', 'checkbox'] as $type) {
            foreach ($hostile as $i => $value) {
                $cases["$type hostile $i"] = [['type' => $type] + $options, $value, null];
            }
        }

        return $cases;
    }

    #[DataProvider('cases')]
    public function testValidation(array $element, $value, ?bool $expected): void {
        try {
            [$valid, $error] = $this->_validate($element, $value);
        } catch (Throwable $e) {
            $this->fail(sprintf('%s threw %s: %s (%s:%d)', json_encode($element), get_class($e), $e->getMessage(), basename($e->getFile()), $e->getLine()));
        }

        if ($expected === null) {
            // Hostile: whatever the answer, an invalid value has a message
            $this->assertTrue($valid || !empty($error), 'Invalid without an error message');
            return;
        }

        $this->assertSame($expected, $valid, json_encode(['element' => $element, 'value' => is_string($value) ? substr($value, 0, 80) : $value, 'error' => $error]));
        if (!$expected) {
            $this->assertNotEmpty($error, 'An invalid value needs a message');
        }
    }

    public function testACustomValidation(): void {
        [$valid, $error] = $this->_validate(['type' => 'text', 'validation' => function ($element) {
            $element->error('Taken.');
            return false;
        }], 'ana');
        $this->assertFalse($valid);
        $this->assertSame('Taken.', $error);

        [$valid] = $this->_validate(['type' => 'text', 'validation' => fn() => true, 'required' => true], '');
        $this->assertTrue($valid, 'A callback that returns true decides');
    }

    public function testARequiredCallback(): void {
        [$valid] = $this->_validate(['type' => 'text', 'required' => fn() => false], '');
        $this->assertTrue($valid);
    }

    public function testADisabledOrReadOnlyFieldIgnoresThePostedValue(): void {
        foreach (['disabled', 'readOnly'] as $option) {
            [$valid, , $field] = $this->_validate(['type' => 'number', 'value' => 5, $option => true], 'not a number');
            $this->assertTrue($valid, $option);
            $this->assertNotSame('not a number', $field->value(), $option);
        }
    }

    public function testTheFormIsInvalidWhenOneFieldIs(): void {
        $form = new Form(['form' => 'test', 'submittedData' => ['a' => 'ok', 'b' => 'x'], 'action' => '/test']);
        $form->elements()->loadAll([
            ['type' => 'text', 'name' => 'a', 'required' => true],
            ['type' => 'number', 'name' => 'b'],
        ]);

        $this->assertFalse($form->isValid());
        $this->assertFalse($form->elements()->get('a')->hasError());
        $this->assertTrue($form->elements()->get('b')->hasError());
    }

/**
 * A localized date is the date of the user's locale, saved in the
 * element's format: 08/12/2026 is 8 December in pt and 12 August in
 * en-us, never one read as the other.
 */
    public function testALocalizedDateIsTheLocalesDate(): void {
        $locale = I18n::locale();
        try {
            I18n::locale('pt');
            [$valid, $error, $field] = $this->_validate(['type' => 'date', 'minDate' => '2026-11-01'], '08/12/2026');
            $this->assertTrue($valid, (string)$error);
            $this->assertSame('2026-12-08', $field->data()->request());

            I18n::locale('en-us');
            [$valid, , $field] = $this->_validate(['type' => 'date', 'minDate' => '2026-11-01'], '08/12/2026');
            $this->assertFalse($valid, '12 August is before the minimum');
            [$valid, , $field] = $this->_validate(['type' => 'date'], '08/12/2026');
            $this->assertSame('2026-08-12', $field->data()->request());

            [$valid, , $field] = $this->_validate(['type' => 'date', 'dateFormat' => 'd/m/Y', 'maxDate' => '2026-12-31'], '08/12/2026');
            $this->assertTrue($valid, 'In the element\'s own format, as is');
            $this->assertSame('08/12/2026', $field->data()->request());
        } finally {
            I18n::locale($locale);
        }
    }

}
