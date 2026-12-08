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
 * `<input type="hidden">`; a multiple one is one input per value (`name[]`).
 * A hidden field is only its control: no label, description or error.
 */
class Hidden extends Widget {

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return '';
    }

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $attrs = static::without($attrs, ['required', 'placeholder', 'maxlength', 'minlength', 'pattern', 'readonly', 'aria-describedby', 'aria-invalid', 'aria-labelledby']);
        $attrs['type'] = 'hidden';

        if (method_exists($element, 'multiple') && $element->multiple()) {
            $html = '';
            $id = (string)($attrs['id'] ?? '');
            $name = preg_replace('/\[\]$/', '', (string)($attrs['name'] ?? ''));
            foreach ((array)$element->getValueOutput() as $index => $value) {
                $html .= static::open('input', ['id' => $id . '-' . $index, 'name' => $name . '[]', 'type' => 'hidden', 'value' => is_array($value) ? json_encode($value) : $value]);
            }
            return $html;
        }

        if (isset($attrs['value']) && is_array($attrs['value'])) {
            $attrs['value'] = json_encode($attrs['value']);
        }

        return static::open('input', $attrs);
    }

}
