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
use Nata\Form\Theme;

/**
 * A segmented control: the options side by side as buttons. Each one is
 * still a radio (theme class 'segmented.input', hidden from view but not
 * from the keyboard or screen readers) in its `<label>` ('segmented.option',
 * styled by `has-[:checked]`), so it works without JavaScript; the group is
 * 'segmented'.
 */
class Segmented extends Radios {

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return 'segmented.input';
    }

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $name = $attrs['name'] ?? null;
        $disabled = $element->disabled() || !empty($attrs['disabled']);

        $group = static::without($attrs, ['name', 'value', 'class', 'type', 'placeholder', 'required', 'disabled', 'readonly', 'multiple', 'maxlength', 'minlength', 'pattern', 'aria-invalid']);
        $group['class'] = $theme->class('segmented');
        if ($theme->groups() !== 'fieldset') {
            $group['role'] = 'radiogroup';
        } else {
            unset($group['aria-describedby'], $group['aria-labelledby']);
        }

        $html = '';
        foreach ($element->options()->get() as $option) {
            $optionDisabled = $disabled || $option->disabled();
            $input = [
                'id' => $option->id(),
                'name' => $name,
                'type' => 'radio',
                'value' => (string)$option->value(),
                'class' => $attrs['class'] ?? '',
                'checked' => $option->checked() ? true : null,
                'disabled' => $optionDisabled ? true : null,
                'required' => $attrs['required'] ?? null,
            ];
            $html .= static::tag('label', ['for' => $option->id(), 'class' => $theme->class('segmented.option')],
                static::open('input', $input) . static::tag('span', [], static::h((string)$option->label()))
            );
        }

        return static::tag('div', $group, $html);
    }

}
