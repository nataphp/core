<?php
/**
 * NataPHP Framework
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @since         NataPHP 3.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Form\Widget;

use Nata\Form\Element;
use Nata\Form\Element\Radio;
use Nata\Form\Theme;

/**
 * Switches (`<input type="checkbox" role="switch">`, theme class 'toggle').
 *
 * - Checkboxes: each box drawn as a switch; they send the same.
 * - A radio of two options (Yesno: yes and no): one switch, named by the
 *   field's label. On sends the first option, off the second (a hidden
 *   input before it), so "no" is an answer, not an empty field.
 */
class Toggle extends Checkboxes {

/**
 * Input type ('toggle' is a checkbox with role="switch").
 *
 * @var string
 */
    protected $_type = 'toggle';

/**
 * Whether the element is a radio of two options, one switch.
 *
 * @param \Nata\Form\Element $element Element
 * @return bool
 */
    public function binary(Element $element): bool {
        return $element instanceof Radio && $element->options()->count() === 2;
    }

/**
 * @inheritDoc
 */
    public function labelable(Element $element): bool {
        return $this->binary($element);
    }

/**
 * @inheritDoc
 */
    public function group(Element $element): bool {
        return !$this->binary($element) && parent::group($element);
    }

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        if (!$this->binary($element)) {
            return parent::render($element, $attrs, $options, $theme);
        }

        [$on, $off] = array_values($element->options()->get());
        $disabled = $element->disabled() || !empty($attrs['disabled']);

        // required is not for a switch: off ("no") is an answer
        $input = static::without($attrs, ['value', 'type', 'placeholder', 'required', 'multiple', 'maxlength', 'minlength', 'pattern']);
        $input['type'] = 'checkbox';
        $input['role'] = 'switch';
        $input['value'] = $this->_value($on->value());
        $input['checked'] = $on->checked() ? true : null;
        $input['disabled'] = $disabled ? true : null;

        $hidden = [
            'type' => 'hidden',
            'name' => $attrs['name'] ?? null,
            'value' => $this->_value($off->value()),
            'disabled' => $disabled ? true : null,
        ];

        return static::open('input', $hidden) . static::open('input', $input);
    }

/**
 * The value an option sends: true and false as 1 and 0 (Yesno), not "1"
 * and "" (an empty "no").
 *
 * @param mixed $value Option value
 * @return string
 */
    protected function _value($value): string {
        return is_bool($value) ? ($value ? '1' : '0') : (string)$value;
    }

}
