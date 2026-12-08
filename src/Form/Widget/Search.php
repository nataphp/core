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
 * Search: `<input type="search">` with its submit button (the element's
 * label is the button's text).
 */
class Search extends Input {

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $attrs['type'] = 'search';
        $attrs['class'] = static::classes($attrs['class'] ?? '', $theme->class('grouped'));
        $button = static::tag('button', ['type' => 'submit', 'class' => $theme->class('search.button')], static::h($options['button'] ?? (string)$element->label() ?: __('Search')));

        return static::tag('div', ['class' => $theme->class('group')], static::open('input', $attrs) . $button);
    }

}
