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
 * Url element.
 */
class Url extends Input {
    

/**
 * An array only with multiple values.
 *
 * @return bool
 */
    protected function _acceptsArray(): bool {
        return (bool)$this->_multiple;
    }

/**
 * Validation.
 *
 * @param string $data Data to be validated
 * @return boolean True if valid, false otherwise
 */
    protected function _valid($data) {
        $urls = [];
        // Multiple: each URL of the list
        foreach ((array)$data as $key => $url) {
            if (!is_string($url)) {
                $this->_error = __('It must be a valid URL.');
                return false;
            }
            // Without a scheme ("example.com", "httpbin.org"), http://
            if (!preg_match('~^[a-z][a-z0-9+.-]*://~i', $url)) {
                $url = 'http://' . $url;
            }
            if (!Validation::url($url, true)) {
                $this->_error = __('It must be a valid URL.');
                return false;
            }
            $urls[$key] = $url;
        }
        $this->data(is_array($data) ? $urls : reset($urls));
        return true;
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
