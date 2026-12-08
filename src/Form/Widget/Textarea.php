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
use Nata\Form\Element\Editor;
use Nata\Form\Theme;

/**
 * `<textarea>`, with addons and translations as the input. The `editor`
 * element is a textarea the script replaces with the editor.
 */
class Textarea extends Input {

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return 'textarea';
    }

/**
 * @inheritDoc
 */
    public function textConstraints(Element $element): bool {
        return true;
    }

/**
 * The editor hides its textarea: a `<label for>` would point at nothing visible.
 *
 * @inheritDoc
 */
    public function labelable(Element $element): bool {
        return !($element instanceof Editor);
    }

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        unset($attrs['type']);
        $value = array_key_exists('value', $attrs) ? $attrs['value'] : $element->getValueOutput();
        unset($attrs['value']);

        if (!isset($attrs['rows']) && method_exists($element, 'rows') && $element->rows()) {
            $attrs['rows'] = $element->rows();
        }

        $grouped = $this->hasAddons($element);
        if ($grouped) {
            $attrs['class'] = static::classes($attrs['class'] ?? '', $theme->class('grouped'));
        }

        if ($element->translate()) {
            $control = $this->translations($element, $attrs, fn (array $attrs, string $value) => static::tag('textarea', $attrs, static::h($value)));
        } else {
            $control = static::tag('textarea', $attrs, static::h(is_array($value) ? '' : $value));
        }

        return $grouped ? $this->addons($element, $control, $theme) : $control;
    }

}
