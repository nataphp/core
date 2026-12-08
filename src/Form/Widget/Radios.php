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

/**
 * Radios: always a group, one `<label>` per option. `required` goes to each
 * radio (a group of radios is required as a whole).
 */
class Radios extends Checkboxes {

/**
 * Input type.
 *
 * @var string
 */
    protected $_type = 'radio';

/**
 * @inheritDoc
 */
    public function single(Element $element): bool {
        return false;
    }

}
