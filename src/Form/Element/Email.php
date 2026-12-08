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
 * Email element.
 */
class Email extends Input {

/**
 * An array only with multiple values.
 *
 * @return bool
 */
    protected function _acceptsArray(): bool {
        return (bool)$this->_multiple;
    }

/**
 * Preset email host.
 *
 * @var string
 */
    protected $_host;


/**
 * Pseudo-constructor.
 *
 * @return void
 */
    public function initialize($config) {
        $config += array(
            'host' => null
        );

        if ($config['host']) {
            $this->_host = $config['host'];

            if ($this->_append === null) {
                $this->_append = '@' . $this->_host;
            }

        }


        parent::initialize($config);
    }

/**
 * Get email by given account and set host.
 *
 * @param string $account Account
 * @return string Email
 */
    protected function _getEmail($account) {
        if (strpos($account, '@') !== false) {
            return $account;
        }
        return $account . '@' . $this->_host;
    }

/**
 * Extrat email acocunt from given email.
 *
 * @param string $email Email
 * @return string Email account
 */
    protected function _getAccount($email) {
        list($account) = explode('@', $email);
        return $account;
    }

/**
 * Validation: each email (of a list too).
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        foreach ((array)$value as $email) {
            if (!is_string($email) || !Validation::email($email)) {
                return __('This email is invalid.');
            }
        }
        return null;
    }

/**
 * Parse: with a host, an account ("ana") is its email ("ana@host").
 *
 * @param mixed $value Submitted value
 * @return mixed
 */
    protected function _parseValue($value) {
        if (!$this->_host) {
            return $value;
        }
        if (is_array($value)) {
            return array_map(fn($item) => $this->_parseValue($item), $value);
        }
        return is_string($value) ? $this->_getEmail($value) : $value;
    }

/**
 * Format: with a host, the email is shown as its account.
 *
 * @param mixed $value Model value
 * @return mixed
 */
    protected function _formatValue($value) {
        if (!$this->_host) {
            return $value;
        }
        if (is_array($value)) {
            return array_map(fn($item) => $this->_formatValue($item), $value);
        }
        return is_string($value) ? $this->_getAccount($value) : $value;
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
