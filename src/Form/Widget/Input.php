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
 * `<input>` of every text-like type, with its addons (prepend, append and
 * their buttons) and, for a translatable element, one input per language.
 */
class Input extends Widget {

/**
 * HTML type by element type; the others are 'text'.
 *
 * @var array<string, string>
 */
    public const TYPES = [
        'email' => 'email',
        'number' => 'number',
        'url' => 'url',
        'month' => 'month',
        'week' => 'week',
        'time' => 'time',
        'date' => 'date',
        'datetime' => 'datetime-local',
        'datetimelocal' => 'datetime-local',
        'color' => 'color',
        'range' => 'range',
        'search' => 'search',
        'phone' => 'tel',
        'password' => 'password',
    ];

/**
 * Types whose value is text (minlength, maxlength, pattern apply).
 *
 * @var array<int, string>
 */
    protected const TEXT = ['text', 'email', 'password', 'search', 'tel', 'url'];

/**
 * HTML type of an element's input.
 *
 * @param \Nata\Form\Element $element Element
 * @return string
 */
    public static function type(Element $element): string {
        $type = $element->attributes()->get('type');
        if (is_string($type) && $type !== '') {
            return $type;
        }
        return static::TYPES[$element->widgetType()] ?? 'text';
    }

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return 'input.' . static::type($element);
    }

/**
 * @inheritDoc
 */
    public function textConstraints(Element $element): bool {
        return in_array(static::type($element), static::TEXT, true);
    }

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $attrs['type'] = $attrs['type'] ?? static::type($element);
        $grouped = $this->hasAddons($element);
        if ($grouped) {
            $attrs['class'] = static::classes($attrs['class'] ?? '', $theme->class('grouped'));
        }

        $control = $element->translate()
            ? $this->translations($element, $attrs, fn (array $attrs) => static::open('input', $attrs))
            : static::open('input', $attrs);

        return $grouped ? $this->addons($element, $control, $theme) : $control;
    }

/**
 * Whether the element has addons.
 *
 * @param \Nata\Form\Element $element Element
 * @return bool
 */
    public function hasAddons(Element $element): bool {
        foreach (['prependButton', 'prepend', 'append', 'appendButton'] as $method) {
            if (method_exists($element, $method) && $element->{$method}()) {
                return true;
            }
        }
        return false;
    }

/**
 * Wrap a control with the element's addons, in the theme's group.
 *
 * @param \Nata\Form\Element $element Element
 * @param string $control Control HTML
 * @param \Nata\Form\Theme $theme Theme
 * @param string $after HTML after the appended addons (inside the group)
 * @param string $groupClass Extra classes of the group
 * @return string HTML
 */
    public function addons(Element $element, string $control, Theme $theme, string $after = '', string $groupClass = ''): string {
        $html = '';
        foreach ((array)($element->prependButton() ?: []) as $button) {
            $html .= static::tag('button', ['type' => 'button', 'class' => $theme->class('addon.button')], (string)$button);
        }
        foreach ((array)($element->prepend() ?: []) as $addon) {
            $html .= static::tag('span', ['class' => $theme->class('addon')], (string)$addon);
        }
        $html .= $control;
        foreach ((array)($element->append() ?: []) as $addon) {
            $html .= static::tag('span', ['class' => $theme->class('addon')], (string)$addon);
        }
        foreach ((array)($element->appendButton() ?: []) as $button) {
            $html .= static::tag('button', ['type' => 'button', 'class' => $theme->class('addon.button')], (string)$button);
        }
        $html .= $after;

        return static::tag('div', ['class' => static::classes($theme->class('group'), $groupClass)], $html);
    }

/**
 * One control per language, each in its `form-lang-container`, each with
 * every attribute of the element.
 *
 * @param \Nata\Form\Element $element Element
 * @param array $attrs Attributes of the control
 * @param callable $control fn (array $attrs, string $value): string
 * @return string HTML
 */
    public function translations(Element $element, array $attrs, callable $control): string {
        $values = $element->getValueOutput();
        $values = is_array($values) ? $values : [];
        $id = (string)($attrs['id'] ?? '');
        $name = (string)($attrs['name'] ?? '');

        $html = '';
        foreach ($element->languages() as $code => $l10n) {
            $value = $values[$code] ?? '';
            $lang = $attrs;
            $lang['id'] = $id . '-' . $code;
            $lang['name'] = $name . '[' . $code . ']';
            $lang['class'] = static::classes($attrs['class'] ?? '', 'form-control-translate');
            $lang['placeholder'] = $attrs['placeholder'] ?? ($l10n->language ?? $code);
            $lang['lang'] = $code;
            $lang['data-lang-code'] = $code;
            if (array_key_exists('value', $attrs)) {
                $lang['value'] = $value;
            }
            $html .= static::tag('div', ['class' => 'form-lang-container', 'data-lang-code' => $code], $control($lang, (string)$value));
        }
        return $html;
    }

}
