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
 * @since         NataPHP 1.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Form\Element;

use Nata\Form\Element\Input;

/**
 * Week element.
 */
class Week extends Input {

/**
 * Validation: an ISO week, as the browser sends it (2026-W49). Week 53 only in the years that have one.
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        // 28 December is always in the year's last week (52 or 53)
        if (!preg_match('/^(\d{4})-W(\d{2})$/', (string)$value, $match)
            || (int)$match[2] < 1
            || (int)$match[2] > (int)(new \DateTime($match[1] . '-12-28'))->format('W')
        ) {
            return __('Must be a valid week (e.g. 2026-W49).');
        }
        return null;
    }

/**
 * Before render.
 *
 * @param \Nata\Event\Event $event Event instance
 */
    public function beforeRender($event) {
        parent::beforeRender($event);
    }

}