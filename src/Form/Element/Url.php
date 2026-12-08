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
 * Validation: each URL (of a list too), with its scheme (the parse adds http://).
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        foreach ((array)$value as $url) {
            if (!is_string($url) || !Validation::url($url, true)) {
                return __('It must be a valid URL.');
            }
        }
        return null;
    }

/**
 * Parse: a URL without a scheme ("example.com", "httpbin.org") gets
 * http://, also each one of a list.
 *
 * @param mixed $value Submitted value
 * @return mixed
 */
    protected function _parseValue($value) {
        if (is_array($value)) {
            return array_map(fn($url) => $this->_parseValue($url), $value);
        }
        if (is_string($value) && $value !== '' && !preg_match('~^[a-z][a-z0-9+.-]*://~i', $value)) {
            return 'http://' . $value;
        }
        return $value;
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
