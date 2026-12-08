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
 * Upload: the area the upload script turns into the uploader (a `div` with
 * the element's data-*), and a hidden field with its name the script removes.
 * Not a form control: named by the field's label through aria-labelledby.
 */
class Upload extends Widget {

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return 'upload';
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
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $name = $element->attributes()->name();
        $attrs = static::without($attrs, ['name', 'value', 'type', 'placeholder', 'required', 'maxlength', 'minlength', 'pattern']);

        return static::open('input', ['name' => $name, 'type' => 'hidden', 'class' => 'remove-me'])
            . static::tag('div', $attrs);
    }

}
