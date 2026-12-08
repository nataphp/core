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
 * Range: `<input type="range">`, with its options as tick marks (`<datalist>`).
 */
class Range extends Input {

/**
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        return 'input.range';
    }

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $attrs['type'] = 'range';
        $ticks = '';
        if (!$element->options()->isEmpty()) {
            $listId = ($attrs['id'] ?? '') . '-tickmarks';
            $attrs['list'] = $listId;
            $items = '';
            foreach ($element->options()->get() as $option) {
                $items .= static::open('option', ['value' => $option->value(), 'label' => $option->label()]);
            }
            $ticks = static::tag('datalist', ['id' => $listId], $items);
        }
        return static::open('input', $attrs) . $ticks;
    }

}
