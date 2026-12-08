<?php
/**
 * Element rules the docs describe and the code does not keep yet: each case
 * is what a field must do, with its bug id while it does not
 * (Support\KnownIssues).
 */

namespace Nata\Test\Form;

use Nata\Form\Form;
use Nata\Form\OptionRegistry;
use Nata\Form\Renderer;
use Nata\Test\Form\Support\KnownIssues;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ElementRulesTest extends TestCase {

    use KnownIssues;

    private $_valueAsKey;

    protected function setUp(): void {
        $this->_valueAsKey = OptionRegistry::valueAsKey();
        OptionRegistry::valueAsKey(true);
    }

    protected function tearDown(): void {
        OptionRegistry::valueAsKey($this->_valueAsKey);
    }

    private function _form(array $element, ?array $posted, array $config = []): Form {
        $form = new Form($config + ['form' => 'f', 'action' => '/t', 'submittedData' => $posted ?? []]);
        $form->elements()->loadAll([$element + ['name' => 'x']]);
        return $form;
    }

/**
 * Element, posted value, whether the form must accept it, known bug.
 */
    public static function postedValues(): array {
        return [
            'yesno refuses a value that is not yes or no' => [['element' => 'yesno'], 'banana', false, 'FORM-8'],
            'gender refuses a value that is not an option' => [['element' => 'gender'], 'other', false, 'FORM-8'],
            'select refuses a value that is not an option' => [['element' => 'select', 'options' => ['a' => 'A']], 'z', false, null],
            'decimal checks max' => [['element' => 'decimal', 'decimals' => 2, 'max' => 10], '12', false, 'FORM-35'],
            'decimal checks min' => [['element' => 'decimal', 'decimals' => 2, 'min' => 5], '1', false, 'FORM-35'],
            'number checks max' => [['element' => 'number', 'max' => 10], '12', false, null],
            'postal pt refuses extra text' => [['element' => 'postal', 'country' => 'pt'], 'x1000-001y', false, 'FORM-37'],
            'postal pt accepts a code' => [['element' => 'postal', 'country' => 'pt'], '1000-001', true, null],
            'time accepts an hour of one digit' => [['element' => 'time'], '9:05', true, 'FORM-12'],
            'month accepts a year before 2000' => [['element' => 'month'], '1999-05', true, 'FORM-36'],
        ];
    }

    #[DataProvider('postedValues')]
    public function testThePostedValueIsCheckedAsDocumented(array $element, string $posted, bool $valid, ?string $issue): void {
        $this->_known($issue, function () use ($element, $posted, $valid) {
            $form = $this->_form($element, ['x' => $posted]);
            $this->assertSame(
                $valid,
                $form->isValid(),
                sprintf('"%s" should be %s. Error: %s', $posted, $valid ? 'accepted' : 'refused', var_export($form->elements()->get('x')->error(), true))
            );
        });
    }

    public function testTimeGivesTheModelAnHourInItsFormat(): void {
        $this->_known('FORM-12', function () {
            $form = $this->_form(['element' => 'time'], ['x' => '9:05']);
            $this->assertTrue($form->isValid());
            $this->assertSame('09:05', $form->data('x'));
        });
    }

    public function testOptionGroupsWorkOnCheckboxesAndRadios(): void {
        $options = ['Fruit' => ['apple' => 'Apple', 'pear' => 'Pear'], 'Other' => ['bread' => 'Bread']];
        foreach (['checkbox', 'radio'] as $type) {
            $this->_known('FORM-16', function () use ($type, $options) {
                $html = Renderer::field($this->_form(['element' => $type, 'options' => $options], null)->elements()->get('x'));
                $this->assertStringContainsString('value="pear"', $html);
            });
        }
    }

    public function testAnOptionElementWithNoValueIsAnEmptyString(): void {
        $this->_known('FORM-15', function () {
            $element = $this->_form(['element' => 'select', 'options' => ['a' => 'A']], null)->elements()->get('x');
            $this->assertSame('', (string)$element);
        });
    }

    public function testFlattenDataNamesTheFieldsWithoutTheFormName(): void {
        $this->_known('FORM-33', function () {
            $form = $this->_form(['element' => 'text'], null, ['flattenData' => true]);
            $html = Renderer::field($form->elements()->get('x'));
            $this->assertStringContainsString('name="x"', $html);
        });
    }

}
