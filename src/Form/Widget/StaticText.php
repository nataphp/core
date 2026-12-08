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
 * Text shown in the form, not sent (`static_text`).
 */
class StaticText extends Widget {

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return 'static';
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
        $value = $element->getValueOutput();
        $attrs = static::without($attrs, ['name', 'value', 'type', 'required', 'placeholder', 'aria-invalid', 'disabled', 'readonly']);
        return static::tag('p', $attrs, is_array($value) ? '' : static::h($value));
    }

}
