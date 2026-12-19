<?php
/**
 * Round trip: a value of the model is shown, the browser posts back what it
 * shows, and the model gets the same value. Saving an edit form without
 * touching anything must not change the record.
 *
 * The browser is simulated without JavaScript (Support\BrowserForm): it posts
 * the successful controls, each value as its input type keeps it. Every case
 * runs in the default number format (en) and in the Portuguese one (pt: "."
 * for thousands, "," for decimals), with OptionRegistry::valueAsKey(true), as
 * the apps set it.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\OptionRegistry;
use Nata\Form\Renderer;
use Nata\Form\Theme;
use Nata\Http\Request;
use Nata\ORM\Entity;
use Nata\Test\Form\Support\BrowserForm;
use Nata\Test\Form\Support\KnownIssues;
use Nata\Utility\Number as NumberUtility;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RoundTripTest extends TestCase {

    use KnownIssues;

    private $_theme;
    private $_valueAsKey;
    private $_numberFormat;

    protected function setUp(): void {
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
        $this->_theme = Configure::read('Form.theme');
        Configure::write('Form.theme', 'nata');
        Theme::reset();
        $this->_valueAsKey = OptionRegistry::valueAsKey();
        OptionRegistry::valueAsKey(true);
        $this->_numberFormat = NumberUtility::format();
    }

    protected function tearDown(): void {
        Configure::write('Form.theme', $this->_theme);
        Theme::reset();
        OptionRegistry::valueAsKey($this->_valueAsKey);
        NumberUtility::format($this->_numberFormat);
    }

/**
 * Element (beyond name), model value, known bug in en, known bug in pt.
 *
 * @return array<string, array{0: array, 1: mixed, 2: ?string, 3: ?string}>
 */
    public static function values(): array {
        $options = ['a' => 'Option A', 'b' => 'Option B'];
        return [
            'text' => [['element' => 'text'], 'Hello', null, null],
            'text with quotes and accents' => [['element' => 'text'], 'Olá "mundo" <b> & co', null, null],
            'textarea' => [['element' => 'textarea'], "Line 1\nLine 2", 'FORM-39', 'FORM-39'],
            'email' => [['element' => 'email'], 'ana@example.com', null, null],
            'url' => [['element' => 'url'], 'https://example.com/a?b=c', null, null],
            'search' => [['element' => 'search'], 'query', null, null],
            'name' => [['element' => 'name'], 'Ana Silva', null, null],
            'hidden' => [['element' => 'hidden'], 'abc', null, null],
            'text over its maxLength' => [['element' => 'text', 'maxLength' => 5], 'Too long', 'FORM-14', 'FORM-14'],
            'number' => [['element' => 'number'], 42, null, null],
            'number negative' => [['element' => 'number'], -5, null, null],
            'number with decimals' => [['element' => 'number', 'decimals' => 2], 1234.56, null, 'FORM-3'],
            'number in thousands' => [['element' => 'number'], 1234567, null, null],
            'decimal' => [['element' => 'decimal', 'decimals' => 2], 12.5, null, 'FORM-3'],
            'range' => [['element' => 'range', 'min' => 0, 'max' => 10], 5, null, null],
            'rating' => [['element' => 'rating'], 4, null, null],
            'postal' => [['element' => 'postal', 'country' => 'pt'], '1000-001', null, null],
            'fiscalId' => [['element' => 'fiscalId'], '123456789', null, null],
            'year' => [['element' => 'year'], 2026, null, null],
            'gender' => [['element' => 'gender'], 'female', 'FORM-40', 'FORM-40'],
            'yesno yes' => [['element' => 'yesno'], true, null, null],
            'yesno no' => [['element' => 'yesno'], false, null, null],
            'checkbox single, checked' => [['element' => 'checkbox', 'multiple' => false, 'options' => [1 => 'Yes']], 1, null, null],
            'checkbox single, unchecked' => [['element' => 'checkbox', 'multiple' => false, 'options' => [1 => 'Yes']], 0, null, null],
            'checkbox list' => [['element' => 'checkbox', 'options' => $options], ['a', 'b'], 'FORM-6', 'FORM-6'],
            'checkbox list, none checked' => [['element' => 'checkbox', 'options' => $options], [], null, null],
            'radio' => [['element' => 'radio', 'options' => $options], 'b', null, null],
            'select' => [['element' => 'select', 'options' => $options], 'b', null, null],
            'select with 0 as a value' => [['element' => 'select', 'options' => [0 => 'None', 1 => 'One']], 0, null, null],
            'select multiple' => [['element' => 'select', 'multiple' => true, 'options' => $options], ['a', 'b'], null, null],
            'chosen' => [['element' => 'chosen', 'options' => $options], 'a', null, null],
            'country' => [['element' => 'country'], 'PT', 'FORM-5', 'FORM-5'],
            'autocomplete' => [['element' => 'autocomplete', 'options' => $options], 'a', null, null],
            'color' => [['element' => 'color'], '#336699', null, null],
            'date' => [['element' => 'date'], '2026-12-08', null, null],
            'date d/m/Y with the picker' => [['element' => 'date', 'dateFormat' => 'd/m/Y'], '08/12/2026', 'FORM-4', 'FORM-4'],
            'date d/m/Y, native input' => [['element' => 'date', 'dateFormat' => 'd/m/Y', 'datePicker' => false], '08/12/2026', null, null],
            'datetime' => [['element' => 'datetime'], '2026-12-08 14:30', null, null],
            'datetime d/m/Y H:i' => [['element' => 'datetime', 'dateFormat' => 'd/m/Y H:i', 'datePicker' => false], '08/12/2026 14:30', 'FORM-11', 'FORM-11'],
            'datetimelocal' => [['element' => 'datetimelocal'], '2026-12-08 14:30', null, null],
            'time' => [['element' => 'time'], '14:30', null, null],
            'month' => [['element' => 'month'], '2026-12', null, null],
            'month before 2000' => [['element' => 'month'], '1999-05', 'FORM-36', 'FORM-36'],
            'week' => [['element' => 'week'], '2026-W50', null, null],
            'timezone' => [['element' => 'timezone'], 'Europe/Lisbon', null, null],
            'editor' => [['element' => 'editor'], '<p>Hello <strong>world</strong></p>', null, null],
            'staticText' => [['element' => 'staticText'], 'Read only', null, null],
            'disabled text' => [['element' => 'text', 'disabled' => true], 'Kept', null, null],
            'readOnly text' => [['element' => 'text', 'readOnly' => true], 'Kept', null, null],
            'text drawn as static' => [['element' => 'text', 'widget' => 'static'], 'Kept', 'FORM-7', 'FORM-7'],
            'datetime as a Time' => [['element' => 'datetime'], new \Nata\I18n\Time('2026-12-08 14:30'), null, null],
        ];
    }

    public static function cases(): array {
        $cases = [];
        foreach (self::values() as $name => [$element, $value, $en, $pt]) {
            $cases["$name, en"] = [$element, $value, 'en', $en];
            $cases["$name, pt"] = [$element, $value, 'pt', $pt];
        }
        return $cases;
    }

    #[DataProvider('cases')]
    public function testTheModelGetsBackTheValueItShowed(array $element, $value, string $locale, ?string $issue): void {
        if ($locale === 'pt') {
            NumberUtility::format(['thousands' => '.', 'decimals' => ',']);
        }

        $this->_known($issue, function () use ($element, $value) {
            $element += ['name' => 'x', 'label' => 'Field'];

            // The edit page: the record's value, nothing posted
            $shown = $this->_form($element, $value, null);
            $html = Renderer::field($shown->elements()->get('x'));
            $posted = BrowserForm::post($html)['f'] ?? [];

            // Saving it as it is
            $entity = $this->_entity($value);
            $saved = $this->_form($element, $entity, $posted);
            $this->assertTrue(
                $saved->isValid(),
                'The form refused its own value: ' . (string)$saved->elements()->get('x')->error() . "\nPosted: " . json_encode($posted) . "\nHTML: $html"
            );
            $this->assertEquals(
                self::_comparable($value),
                self::_comparable($entity->get('x')),
                "The model's value changed after a save with no change.\nPosted: " . json_encode($posted) . "\nHTML: $html"
            );
        });
    }

/**
 * An empty value: each element of values() with no value in the model, and
 * the known bug when it does not stay empty. A select needs an empty choice
 * to be empty (the browser posts its first option otherwise), so the ones
 * without a placeholder get one.
 */
    public static function empties(): array {
        $issues = [
            'range' => 'FORM-13',
            'timezone' => 'FORM-9',
        ];
        $placeholder = ['select', 'chosen', 'gender', 'country', 'year', 'timezone', 'autocomplete'];
        $cases = [];
        foreach (self::values() as $name => [$element]) {
            if (str_contains($name, ', ') || isset($cases[$element['element']])) {
                continue;
            }
            if (in_array($element['element'], ['staticText', 'hidden'], true) || isset($element['disabled']) || isset($element['readOnly']) || isset($element['widget'])) {
                continue;
            }
            if (in_array($element['element'], $placeholder, true) && empty($element['multiple'])) {
                $element['placeholder'] = '--';
            }
            $cases[$name] = [$element, $issues[$element['element']] ?? null];
        }
        return $cases;
    }

    #[DataProvider('empties')]
    public function testAnEmptyValueStaysEmpty(array $element, ?string $issue): void {
        $this->_known($issue, function () use ($element) {
            $element += ['name' => 'x', 'label' => 'Field'];
            $html = Renderer::field($this->_form($element, null, null)->elements()->get('x'));
            $posted = BrowserForm::post($html)['f'] ?? [];

            $entity = $this->_entity(null);
            $saved = $this->_form($element, $entity, $posted);
            $saved->isValid();
            $value = $entity->get('x');
            $this->assertTrue(
                $value === null || $value === '' || $value === [] || $value === false || $value === 0 || $value === '0',
                'An empty field came back as ' . var_export($value, true) . "\nPosted: " . json_encode($posted)
            );
        });
    }

/**
 * The elements with options in the core default, valueAsKey(false): the
 * options are written label => value.
 */
    public static function labelKeyed(): array {
        $options = ['Option A' => 'a', 'Option B' => 'b'];
        return [
            'select' => [['element' => 'select', 'options' => $options], 'b', null],
            'select multiple' => [['element' => 'select', 'multiple' => true, 'options' => $options], ['a', 'b'], null],
            'radio' => [['element' => 'radio', 'options' => $options], 'b', null],
            'checkbox single' => [['element' => 'checkbox', 'multiple' => false, 'options' => ['Yes' => 1]], 1, null],
            'checkbox list' => [['element' => 'checkbox', 'options' => $options], ['a', 'b'], 'FORM-6'],
            'yesno' => [['element' => 'yesno'], false, null],
            'gender' => [['element' => 'gender'], 'female', null],
            'country' => [['element' => 'country'], 'PT', 'FORM-5'],
        ];
    }

    #[DataProvider('labelKeyed')]
    public function testTheModelGetsBackTheValueWithLabelKeyedOptions(array $element, $value, ?string $issue): void {
        OptionRegistry::valueAsKey(false);
        $this->testTheModelGetsBackTheValueItShowed($element, $value, 'en', $issue);
    }

/**
 * A date and time is the same whether it is a string or a Time (what a
 * datetime column gives): compare the instant.
 */
    private static function _comparable($value) {
        if ($value instanceof \DateTimeInterface) {
            return 'instant ' . $value->format('Y-m-d H:i:s');
        }
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/', $value)) {
            return 'instant ' . date('Y-m-d H:i:s', strtotime($value));
        }
        return $value;
    }

/**
 * A colour typed by hand (`F00`, `#ABC`) is saved as #rrggbb in lowercase.
 */
    public function testATypedColorIsSavedAsSixLowercaseDigits(): void {
        foreach (['F00' => '#ff0000', '#ABC' => '#aabbcc', ' #2563EB ' => '#2563eb'] as $typed => $saved) {
            $entity = $this->_entity(null);
            $form = $this->_form(['element' => 'color', 'name' => 'x'], $entity, ['x' => $typed]);
            $this->assertTrue($form->isValid(), (string)$form->elements()->get('x')->error());
            $this->assertSame($saved, $entity->get('x'));
        }
    }

/**
 * The record being edited.
 */
    private function _entity($value): Entity {
        return new Entity(['id' => 1, 'x' => $value], ['markNew' => false]);
    }

/**
 * A form named f with the element, over the record (or a value for a new
 * one), and the posted data (null: a page view, nothing posted).
 */
    private function _form(array $element, $data, ?array $posted): Form {
        if (!$data instanceof Entity) {
            $data = $this->_entity($data);
        }
        $form = new Form(['form' => 'f', 'action' => '/t', 'data' => $data, 'submittedData' => $posted]);
        $form->request(new class('/t', false) extends Request {
            public function getSession() {
                return new class {
                    public function read($key) { return null; }
                    public function write($key, $value) {}
                    public function delete($key) {}
                };
            }
        });
        $form->elements()->loadAll([$element]);
        return $form;
    }

}
