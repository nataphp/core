<?php
/**
 * NATAPHP – Number with min/max 0 and without decimals, Date/Datetime with an
 * invalid value, the preview of a single file, values outside the options,
 * arrays posted to text fields.
 */

namespace Nata\Test\Form;

use Nata\Event\Event;
use Nata\Form\Form;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class ElementFixesTest extends TestCase {

    /**
     * Error of a field after submitting a value, or null if it is valid.
     */
    private function error(array $element, $value): ?string {
        $element += ['name' => 'field', 'label' => 'Field'];
        $form = new Form(['form' => 'test', 'submittedData' => [$element['name'] => $value]]);
        $form->elements()->loadAll([$element]);

        return $form->isValid() ? null : (string)$form->elements()->get($element['name'])->error();
    }

    // if ($this->min() && ...) ignored a min or max of 0
    public function testNumberMinAndMaxOfZero(): void {
        $this->assertNotNull($this->error(['type' => 'number', 'min' => 0], '-5')); // v1.6.0: valid
        $this->assertNotNull($this->error(['type' => 'number', 'max' => 0], '5')); // v1.6.0: valid
        $this->assertNull($this->error(['type' => 'number', 'min' => 0, 'max' => 10], '0'));
        $this->assertNull($this->error(['type' => 'number', 'min' => 0, 'max' => 10], '10'));
    }

    // Without decimals, (int) cut 3.7 to 3
    public function testNumberWithoutDecimalsRefusesAFraction(): void {
        $this->assertNotNull($this->error(['type' => 'number'], '3.7')); // v1.6.0: valid, saved as 3
        $this->assertNull($this->error(['type' => 'number'], '3'));
        $this->assertNull($this->error(['type' => 'number'], '-12'));
        $this->assertNull($this->error(['type' => 'number', 'decimals' => 2], '3.7'));
    }

    /**
     * The field rendered (beforeRender) after a submission.
     */
    private function rendered(string $type, string $value): string {
        $form = new Form(['form' => 'test', 'submittedData' => ['when' => $value]]);
        $form->elements()->loadAll([['type' => $type, 'name' => 'when', 'label' => 'When']]);
        $element = $form->elements()->get('when');

        $this->assertFalse($form->isValid());
        $element->beforeRender(new Event('Form.beforeRender', $element));

        return (string)(new ReflectionProperty($element, '_value'))->getValue($element);
    }

    // Date::_valid() set the error and went on to new Time() of the invalid
    // value (an exception); beforeRender() did the same with the value
    public function testAnInvalidDateIsAnErrorAndComesBackAsTyped(): void {
        $this->assertNotNull($this->error(['type' => 'date'], 'not a date')); // v1.6.0: exception
        $this->assertSame('not a date', $this->rendered('date', 'not a date'));
        $this->assertSame('not a date', $this->rendered('datetime', 'not a date')); // v1.6.0: exception
    }

    // A single file as an array (path, name...) went through the loop of a
    // list of files: _getPreview('uploads/a.png'), a TypeError
    public function testPreviewOfASingleFile(): void {
        $form = new Form(['form' => 'test', 'submittedData' => []]);
        $form->elements()->loadAll([['type' => 'upload', 'name' => 'doc', 'label' => 'Doc', 'accept' => '*']]);
        $element = $form->elements()->get('doc');
        $element->files(['path' => 'uploads/a.txt', 'name' => 'a.txt', 'mime' => 'text/plain']);

        $element->beforeRender(new Event('Form.beforeRender', $element));

        $this->assertSame('uploads/a.txt', $element->files()['_preview']);
    }

    // Any posted value was accepted, also one the form does not offer
    public function testValuesOutsideTheOptions(): void {
        $options = [['value' => 'a', 'label' => 'A'], ['value' => 'b', 'label' => 'B']];

        foreach (['select', 'radio'] as $type) {
            $this->assertNull($this->error(['type' => $type, 'options' => $options], 'a'), $type);
            $this->assertNotNull($this->error(['type' => $type, 'options' => $options], 'z'), $type); // v1.6.0: valid
        }

        $multiple = ['type' => 'select', 'options' => $options, 'multiple' => true];
        $this->assertNull($this->error($multiple, ['a', 'b']));
        $this->assertNotNull($this->error($multiple, ['a', 'z']));

        $checkbox = ['type' => 'checkbox', 'options' => $options, 'multiple' => true];
        $this->assertNull($this->error($checkbox, ['b']));
        $this->assertNotNull($this->error($checkbox, ['b', 'z']));

        $year = ['type' => 'year', 'start' => 2000, 'end' => 2030];
        $this->assertNull($this->error($year, '2026'));
        $this->assertNotNull($this->error($year, '1999'));
        $this->assertNotNull($this->error($year, '20x6'));

        // onlyOptions: false, for options that change in the browser
        $this->assertNull($this->error(['type' => 'select', 'options' => $options, 'onlyOptions' => false], 'z'));
        $this->assertNull($this->error($year + ['onlyOptions' => false], '1999'));
    }

    // name[]=x on a text field: saved as an array, or, with maxLength, a
    // FormException (a 500)
    public function testArraysPostedToTextFields(): void {
        $this->assertNotNull($this->error(['type' => 'text'], ['x', 'y'])); // v1.6.0: valid
        $this->assertNotNull($this->error(['type' => 'text', 'maxLength' => 5], ['x'])); // v1.6.0: FormException
        $this->assertNotNull($this->error(['type' => 'email'], ['a@example.com']));
        $this->assertNotNull($this->error(['type' => 'textarea'], ['x']));

        // A translatable field takes one value per language, each within the rules
        $translatable = ['type' => 'text', 'translate' => true, 'maxLength' => 5];
        $this->assertNull($this->error($translatable, ['pt' => 'Olá', 'en' => 'Hi']));
        $this->assertNotNull($this->error($translatable, ['pt' => 'Olá', 'en' => 'Hello there'])); // v1.6.0: FormException
    }

}
