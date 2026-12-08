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

use Nata\Utility\Validation;

/**
 * Month element.
 */
class Month extends Input {

/**
 * Default date format.
 *
 * @var string
 */
    protected $_dateFormat = 'Y-m';
    

/**
 * Pseudo-constructor.
 *
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        if (!empty($config['dateFormat'])) {
            $this->_dateFormat = $config['dateFormat'];
        }
    }

/**
 * Get/set the date format (PHP date(): 'Y-m', 'm/Y'…).
 *
 * @param string|null $dateFormat Date format
 * @return $this|string
 */
    public function dateFormat(?string $dateFormat = null) {
        return $this->_property('_dateFormat', $dateFormat);
    }

/**
 * Validation: a month in the date format.
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        if (!Validation::date($value, $this->_dateFormat, $this->_match)) {
            return __('Must be a valid date in the format "%s".', array($this->_dateFormat));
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
