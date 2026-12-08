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

use Nata\Form\Element\Text;
use Nata\Utility\Validation;

/**
 * (Human) Name element.
 */
class Name extends Text {

/**
 * Template.
 *
 * @var string
 */
    protected $_widgetType = 'text';


/**
 * Validation: letters, whitespace and hyphens.
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        if (!Validation::humanName($value)) {
            return __('Invalid characters. Only letters, whitespace and hyphens (-) are allowed.');
        }
        return null;
    }

}