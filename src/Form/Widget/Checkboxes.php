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
use Nata\Form\Renderer;

/**
 * Checkboxes: one `<label>` per option with its `<input type="checkbox">`.
 *
 * - A list (multiple, or more than one option) is a group: a `div` with
 *   `role="group"` (or a `fieldset`, as the theme says), the element's id and
 *   its other attributes; `required` never goes to each box (the browser
 *   would ask for all). An empty hidden field first sends "nothing checked".
 * - A single checkbox (one option, not multiple) is the control itself: the
 *   option's text names it, a hidden "0" before it sends "unchecked", and it
 *   gets aria-describedby/aria-invalid/required.
 */
class Checkboxes extends Widget {

/**
 * Input type.
 *
 * @var string
 */
    protected $_type = 'checkbox';

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return $this->_type;
    }

/**
 * @inheritDoc
 */
    public function labelable(Element $element): bool {
        return false;
    }

/**
 * @inheritDoc
 */
    public function group(Element $element): bool {
        return !$this->single($element);
    }

/**
 * Whether the element is one checkbox (one option, not multiple).
 *
 * @param \Nata\Form\Element $element Element
 * @return bool
 */
    public function single(Element $element): bool {
        $multiple = method_exists($element, 'multiple') && $element->multiple();
        return !$multiple && $element->options()->count() === 1;
    }

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $name = $attrs['name'] ?? null;
        $inputClass = $attrs['class'] ?? '';
        $inline = method_exists($element, 'inline') && $element->inline();
        $disabled = $element->disabled() || !empty($attrs['disabled']);

        if ($this->single($element)) {
            $option = current($element->options()->get());
            $input = static::without($attrs, ['id', 'name', 'value', 'class', 'type', 'placeholder', 'aria-labelledby']);
            return $this->_choice($element, $option, $name, $inputClass, $input, $theme, $inline, $disabled, true);
        }

        // The list: the element's attributes (id, data-show-when…) on the group
        $group = static::without($attrs, ['name', 'value', 'class', 'type', 'placeholder', 'required', 'disabled', 'readonly', 'multiple', 'maxlength', 'minlength', 'pattern', 'aria-invalid']);
        $group['class'] = $theme->class('choices');
        if ($theme->groups() !== 'fieldset') {
            $group['role'] = 'group';
        } else {
            unset($group['aria-describedby'], $group['aria-labelledby']);
        }

        $html = $this->_type === 'checkbox' ? static::open('input', ['type' => 'hidden', 'name' => $name]) : '';
        foreach ($element->options()->get() as $option) {
            $html .= $this->_choice($element, $option, $name, $inputClass, ['required' => $this->_type === 'radio' ? ($attrs['required'] ?? null) : null], $theme, $inline, $disabled, false);
        }

        return static::tag('div', $group, $html);
    }

/**
 * One option: its label with the input and text.
 *
 * @param \Nata\Form\Element $element Element
 * @param \Nata\Form\Option $option Option
 * @param string|null $name Name of the inputs
 * @param string $inputClass Classes of the input
 * @param array $extra Extra attributes of the input
 * @param \Nata\Form\Theme $theme Theme
 * @param bool $inline Options in a line
 * @param bool $disabled Element disabled
 * @param bool $single The element is this one checkbox
 * @return string HTML
 */
    protected function _choice(Element $element, $option, $name, string $inputClass, array $extra, Theme $theme, bool $inline, bool $disabled, bool $single): string {
        $id = $option->id();
        $optionDisabled = $disabled || $option->disabled();

        $input = [
            'id' => $id,
            'name' => $name,
            'type' => $this->_type,
            'value' => (string)$option->value(),
            'class' => $inputClass,
            'checked' => $option->checked() ? true : null,
            'disabled' => $optionDisabled ? true : null,
        ] + $extra;
        if ($this->_type === 'toggle') {
            $input['type'] = 'checkbox';
            $input['role'] = 'switch';
        }
        foreach ($option->attributes()->toArray() as $attr => $value) {
            if ($attr === 'data') {
                foreach ((array)$value as $key => $data) {
                    $input['data-' . $key] = $data;
                }
            } elseif ($attr === 'class') {
                $input['class'] = static::classes($input['class'], $value);
            } elseif ($attr !== 'id') {
                $input[$attr] = $value;
            }
        }

        $html = '';
        if ($single && $this->_type !== 'radio') {
            $html .= static::open('input', ['id' => $id . '-hidden', 'name' => $name, 'type' => 'hidden', 'value' => '0']);
        }
        $html .= static::open('input', $input);
        $html .= $this->_text($option, $theme);

        $class = static::classes(
            $theme->class('choice'),
            $inline ? $theme->class('choice.inline') : '',
            $optionDisabled ? $theme->class('choice.disabled') : ''
        );

        return static::tag('label', ['for' => $id, 'class' => $class], $html);
    }

/**
 * Text of an option: its label, or label, description and icon.
 *
 * @param \Nata\Form\Option $option Option
 * @param \Nata\Form\Theme $theme Theme
 * @return string HTML
 */
    protected function _text($option, Theme $theme): string {
        $label = (string)$option->label();
        $description = (string)$option->description();
        $icon = $option->icon();

        if ($description === '' && !$icon) {
            return static::tag('span', ['class' => $theme->class('choice.label')], static::h($label));
        }

        $html = '';
        if ($icon) {
            $src = $icon;
            try {
                $src = Renderer::view()->Image->adaptive(['file' => $icon, 'size' => '128x128']) ?: $icon;
            } catch (\Throwable $e) {
                // An icon that is not a file of the storage: its URL as given
            }
            $html .= static::open('img', ['src' => $src, 'alt' => '', 'class' => $theme->class('choice.icon')]);
        }
        $text = static::tag('span', ['class' => $theme->class('choice.title')], static::h($label));
        if ($description !== '') {
            $text .= static::tag('span', ['class' => $theme->class('choice.description')], static::h($description));
        }

        return $html . static::tag('span', ['class' => $theme->class('choice.text')], $text);
    }

}
