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
 * Rating: a hidden input the rating script draws as stars (a `span` when
 * disabled or read-only). Not a form control.
 */
class Rating extends Widget {

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return 'rating';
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
        unset($attrs['placeholder'], $attrs['maxlength'], $attrs['minlength'], $attrs['pattern']);
        if ($element->disabled() || $element->readOnly()) {
            return static::tag('span', static::without($attrs, ['name', 'value', 'type', 'required']));
        }
        $attrs['type'] = 'hidden';
        return static::open('input', $attrs);
    }

}
