<?php
/**
 * NATAPHP – An option with the value '' (`'' => 'Nobody'`) was dropped
 * without a warning: the browser then selected the first real option and the
 * form saved it.
 */

namespace Nata\Test\Form;

use Nata\Event\Event;
use Nata\Form\Form;
use Nata\Form\OptionRegistry;
use PHPUnit\Framework\TestCase;

class SelectEmptyOptionTest extends TestCase {

/**
 * Value of OptionRegistry::valueAsKey() before the test.
 *
 * @var bool
 */
    private $_valueAsKey;

/**
 * The apps declare the options as value => label.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_valueAsKey = OptionRegistry::valueAsKey();
        OptionRegistry::valueAsKey(true);
    }

/**
 * Restore valueAsKey.
 *
 * @return void
 */
    protected function tearDown(): void {
        OptionRegistry::valueAsKey($this->_valueAsKey);
        parent::tearDown();
    }

/**
 * The options of a field, after beforeRender(), as value => [label, selected].
 *
 * @param array $element Element configuration.
 * @param mixed $value Data of the field (null: none).
 * @return array Options.
 */
    private function _rendered(array $element, $value = null): array {
        $element += ['type' => 'select', 'name' => 'field', 'label' => 'Field'];
        $config = ['form' => 'test', 'submittedData' => []];
        if ($value !== null) {
            $config['data'] = [$element['name'] => $value];
        }
        $form = new Form($config);
        $form->elements()->loadAll([$element]);
        $field = $form->elements()->get($element['name']);
        $field->beforeRender(new Event('Form.beforeRender', $field));

        $options = [];
        foreach ($field->options()->get() as $option) {
            $options[(string)$option->value()] = [$option->label(), (bool)$option->selected()];
        }

        return $options;
    }

/**
 * The empty option is rendered and selected when there is no value.
 *
 * @return void
 */
    public function testTheEmptyOptionIsRenderedAndSelectedWithoutAValue(): void {
        $options = $this->_rendered(['options' => ['' => 'Nobody', 1 => 'A', 2 => 'B']]);

        $this->assertSame(['' => ['Nobody', true], '1' => ['A', false], '2' => ['B', false]], $options); // v2.2.2: ['1' => ..., '2' => ...]
    }

/**
 * With a value, that option is selected and the empty one is not.
 *
 * @return void
 */
    public function testWithAValueTheEmptyOptionIsNotSelected(): void {
        $options = $this->_rendered(['options' => ['' => 'Nobody', 1 => 'A', 2 => 'B']], 2);

        $this->assertSame(['' => ['Nobody', false], '1' => ['A', false], '2' => ['B', true]], $options);
    }

/**
 * The value 0 is a value, not "empty".
 *
 * @return void
 */
    public function testZeroIsNotTheEmptyOption(): void {
        $options = $this->_rendered(['options' => ['' => 'Pending', 1 => 'Validated', 0 => 'Rejected']], 0);

        $this->assertSame(['' => ['Pending', false], '1' => ['Validated', false], '0' => ['Rejected', true]], $options);
    }

/**
 * With a placeholder too, the explicit empty option wins: one empty option.
 *
 * @return void
 */
    public function testWithAPlaceholderThereIsOnlyOneEmptyOption(): void {
        $options = $this->_rendered(['placeholder' => 'Choose', 'options' => ['' => 'Nobody', 1 => 'A']]);

        $this->assertSame(['' => ['Nobody', true], '1' => ['A', false]], $options);
    }

/**
 * Without an empty option the placeholder stays as it was.
 *
 * @return void
 */
    public function testThePlaceholderWithoutAnEmptyOption(): void {
        $options = $this->_rendered(['placeholder' => 'Choose', 'options' => [1 => 'A']]);

        $this->assertSame([' ' => ['Choose', false], '1' => ['A', false]], $options);
    }

/**
 * The same in an option group.
 *
 * @return void
 */
    public function testTheEmptyOptionInAGroup(): void {
        $form = new Form(['form' => 'test', 'submittedData' => []]);
        $form->elements()->loadAll([['type' => 'select', 'name' => 'field', 'options' => ['People' => ['' => 'Nobody', 1 => 'A']]]]);
        $this->assertTrue($form->elements()->get('field')->options()->has(''));
    }

}
