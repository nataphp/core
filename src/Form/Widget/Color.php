<?php
/**
 * NataPHP Framework
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Form\Widget;

use Nata\Form\Element;

/**
 * Color: a text input with the hexadecimal colour, which nata.form.js turns
 * into the core's picker (`data-nata-color`). With `'attrs' => ['type' =>
 * 'color']` it is the browser's `<input type="color">`.
 */
class Color extends Input {

/**
 * @inheritDoc
 */
    public static function type(Element $element): string {
        $type = $element->attributes()->get('type');
        return is_string($type) && $type !== '' ? $type : 'text';
    }

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return 'input.color';
    }

}
