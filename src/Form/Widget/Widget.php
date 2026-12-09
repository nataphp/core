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
use Nata\Utility\Inflector;

/**
 * A widget writes the control of an element: the `<input>`, `<select>`, list
 * of checkboxes… without the label, description or error around it (that is
 * the theme's field template).
 *
 * It gets the control's attributes already built by the renderer: id, name,
 * value, the theme's classes plus the element's and the render's, the
 * constraint attributes and the aria attributes.
 */
abstract class Widget {

/**
 * Order of the attributes: these first, then the others as they come,
 * then the constraints, aria-* and data-*.
 *
 * @var array<int, string>
 */
    protected const FIRST = ['id', 'name', 'type', 'value', 'class'];

/**
 * Constraint attributes, written after the others.
 *
 * @var array<int, string>
 */
    protected const CONSTRAINTS = ['required', 'minlength', 'maxlength', 'min', 'max', 'step', 'pattern'];

/**
 * Position of FIRST and CONSTRAINTS names (built once, see order()).
 *
 * @var array<string, int>|null
 */
    private static $_first;
    private static $_constraints;

/**
 * `data-*` names already dasherized.
 *
 * @var array<string, string>
 */
    private static $_dataNames = [];

/**
 * Write the control.
 *
 * @param \Nata\Form\Element $element Element
 * @param array $attrs Attributes of the control
 * @param array $options Widget options (the element's widgetOptions and the render's widget_options)
 * @param \Nata\Form\Theme $theme Theme
 * @return string HTML
 */
    abstract public function render(Element $element, array $attrs, array $options, Theme $theme): string;

/**
 * Whether a `<label for>` can name the control. A widget whose control is
 * not a form control (a `<div>`, a list of options) says no: the field's
 * label is then a `span` and the control gets `aria-labelledby`.
 *
 * @param \Nata\Form\Element $element Element
 * @return bool
 */
    public function labelable(Element $element): bool {
        return true;
    }

/**
 * Whether the control is a list of options named as a group (`role="group"`).
 *
 * @param \Nata\Form\Element $element Element
 * @return bool
 */
    public function group(Element $element): bool {
        return false;
    }

/**
 * Theme class key of the control ('input', 'select'…).
 *
 * @param \Nata\Form\Element $element Element
 * @return string
 */
    public function classKey(Element $element): string {
        return 'input';
    }

/**
 * Whether the constraint attributes of text (minlength, maxlength, pattern)
 * apply to this control.
 *
 * @param \Nata\Form\Element $element Element
 * @return bool
 */
    public function textConstraints(Element $element): bool {
        return false;
    }

/**
 * An opening tag (or a void element).
 *
 * @param string $name Tag name
 * @param array $attrs Attributes
 * @return string HTML
 */
    public static function open(string $name, array $attrs = []): string {
        $attrs = static::attrs($attrs);
        return '<' . $name . ($attrs === '' ? '' : ' ' . $attrs) . '>';
    }

/**
 * An element with content. The content is HTML (escape text with h()).
 *
 * @param string $name Tag name
 * @param array $attrs Attributes
 * @param string $content HTML content
 * @return string HTML
 */
    public static function tag(string $name, array $attrs = [], string $content = ''): string {
        return static::open($name, $attrs) . $content . '</' . $name . '>';
    }

/**
 * Escape text for HTML (entities already in the text stay as they are, as
 * the values of the elements come encoded).
 *
 * @param mixed $text Text
 * @return string
 */
    public static function h($text): string {
        if ($text === null || $text === false) {
            return '';
        }
        return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

/**
 * Attributes as HTML, in a fixed order.
 *
 * - `true`: the attribute alone (`required`, `selected`);
 * - `false` or `null`: left out (a `data-*` keeps `false` as "false", which
 *   the scripts read);
 * - an array: classes joined with spaces, any other attribute as JSON.
 *
 * @param array $attrs Attributes
 * @return string HTML
 */
    public static function attrs(array $attrs): string {
        $html = [];
        foreach (static::order($attrs) as $name => $value) {
            $name = (string)$name;
            $isData = strncmp($name, 'data-', 5) === 0;

            if ($value === null || ($value === false && !$isData)) {
                continue;
            }
            if ($isData) {
                $name = self::$_dataNames[$name] ??= Inflector::dasherize($name);
            }

            if ($value === true && !$isData) {
                $html[] = $name;
                continue;
            }

            if (is_array($value)) {
                $value = $name === 'class' ? implode(' ', array_filter($value, 'strlen')) : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }

            if ($name === 'class') {
                $value = trim(preg_replace('/\s+/', ' ', (string)$value));
                if ($value === '') {
                    continue;
                }
            }

            $html[] = $name . '="' . static::h($value) . '"';
        }
        return implode(' ', $html);
    }

/**
 * Order attributes: id, name, type, value, class, the others, constraints,
 * aria-*, data-*.
 *
 * @param array $attrs Attributes
 * @return array
 */
    public static function order(array $attrs): array {
        // One pass, with the positions looked up (not searched): this runs
        // for every tag, every <option> included
        $firstRank = self::$_first ??= array_flip(self::FIRST);
        $constraintRank = self::$_constraints ??= array_flip(self::CONSTRAINTS);
        $first = $others = $constraints = $aria = $data = [];
        foreach ($attrs as $name => $value) {
            $name = (string)$name;
            if (isset($firstRank[$name])) {
                $first[$firstRank[$name]] = [$name, $value];
            } elseif (isset($constraintRank[$name])) {
                $constraints[$constraintRank[$name]] = [$name, $value];
            } elseif (strncmp($name, 'aria-', 5) === 0) {
                $aria[$name] = $value;
            } elseif (strncmp($name, 'data-', 5) === 0) {
                $data[$name] = $value;
            } else {
                $others[$name] = $value;
            }
        }

        $ordered = [];
        if ($first) {
            ksort($first);
            foreach ($first as [$name, $value]) {
                $ordered[$name] = $value;
            }
        }
        if ($constraints) {
            ksort($constraints);
            foreach ($constraints as [$name, $value]) {
                $others[$name] = $value;
            }
        }

        return $ordered + $others + $aria + $data;
    }

/**
 * Join classes, without empty ones or repeated ones.
 *
 * @param string|array|null ...$classes Classes
 * @return string
 */
    public static function classes(...$classes): string {
        $list = [];
        foreach ($classes as $class) {
            if (is_array($class)) {
                $class = implode(' ', $class);
            }
            foreach (preg_split('/\s+/', trim((string)$class)) as $name) {
                if ($name !== '') {
                    $list[$name] = true;
                }
            }
        }
        return implode(' ', array_keys($list));
    }

/**
 * Attributes without some names.
 *
 * @param array $attrs Attributes
 * @param array $names Names to leave out
 * @return array
 */
    public static function without(array $attrs, array $names): array {
        return array_diff_key($attrs, array_flip($names));
    }

}
