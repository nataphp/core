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
use Nata\Form\OptionGroup;
use Nata\Form\Theme;

/**
 * `<select>` with its options and option groups.
 *
 * - multiple: an empty hidden field with the same name first, so a select with
 *   nothing chosen is still sent;
 * - read-only: the select is disabled and a hidden field carries the value;
 * - no options: the element's "no options" message instead.
 */
class Select extends Widget {

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return 'select';
    }

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $multiple = method_exists($element, 'multiple') && $element->multiple();
        $name = $attrs['name'] ?? null;
        // label='placeholder' or the render option placeholder: the empty first option
        $placeholder = !$multiple && isset($attrs['placeholder']) && $attrs['placeholder'] !== '' && !$element->options()->has('')
            ? (string)$attrs['placeholder']
            : null;
        unset($attrs['value'], $attrs['type'], $attrs['placeholder']);

        $html = '';
        if ($multiple) {
            $html .= static::open('input', ['type' => 'hidden', 'name' => $name]);
        }

        if ($element->options()->isEmpty()) {
            $message = method_exists($element, 'noOptionsMessage') ? $element->noOptionsMessage() : '';
            return $html . static::tag('p', ['id' => $attrs['id'] ?? null, 'class' => $theme->class('empty')], static::h($message));
        }

        $html .= static::select($element, $attrs, $placeholder);

        if (!$multiple && $element->readOnly()) {
            $value = $element->getValueOutput();
            $html .= static::open('input', ['type' => 'hidden', 'name' => $name, 'value' => is_array($value) ? '' : $value]);
        }

        return $html;
    }

/**
 * The `<select>` of an element with its options.
 *
 * @param \Nata\Form\Element $element Element with options
 * @param array $attrs Attributes of the select
 * @param string|null $placeholder Text of an empty first option
 * @return string HTML
 */
    public static function select(Element $element, array $attrs, ?string $placeholder = null): string {
        // iOS shows the first option of a multiple select as chosen without it
        $items = !empty($attrs['multiple']) ? static::tag('optgroup', ['disabled' => true, 'hidden' => true]) : '';
        if ($placeholder !== null) {
            $items .= static::tag('option', ['value' => ''], static::h($placeholder));
        }
        foreach ($element->options()->get() as $item) {
            if ($item instanceof OptionGroup) {
                $group = '';
                foreach ($item->options() as $option) {
                    $group .= static::option($option);
                }
                $items .= static::tag('optgroup', ['label' => $item->label()], $group);
            } else {
                $items .= static::option($item);
            }
        }
        return static::tag('select', $attrs, $items);
    }

/**
 * One `<option>`.
 *
 * @param \Nata\Form\Option $option Option
 * @return string HTML
 */
    public static function option($option): string {
        $extra = $option->attributes()->toArray();
        unset($extra['id']);
        // An empty class or data list writes nothing (every option has both)
        foreach (['class', 'data'] as $name) {
            if (array_key_exists($name, $extra) && ($extra[$name] === [] || $extra[$name] === null)) {
                unset($extra[$name]);
            }
        }
        $title = $option->description() ?: null;
        if (!$extra && ($title === null || is_string($title))) {
            // Most options: no attributes of their own. The same HTML as
            // tag() below writes (value, title, disabled, selected), without
            // ordering and filtering four attributes for each of them
            return '<option value="' . static::h((string)$option->value()) . '"'
                . ($title === null ? '' : ' title="' . static::h($title) . '"')
                . ($option->disabled() ? ' disabled' : '')
                . ($option->selected() ? ' selected' : '')
                . '>' . static::h($option->label()) . '</option>';
        }

        $attrs = [
            'value' => (string)$option->value(),
            'title' => $title,
            'disabled' => $option->disabled() ? true : null,
            'selected' => $option->selected() ? true : null,
        ];
        foreach ($extra as $name => $value) {
            if ($name === 'data') {
                foreach ((array)$value as $key => $data) {
                    $attrs['data-' . $key] = $data;
                }
            } else {
                $attrs[$name] = $name === 'class' ? static::classes($value) : $value;
            }
        }

        return static::tag('option', $attrs, static::h($option->label()));
    }

}
