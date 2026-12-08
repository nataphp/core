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

use Nata\I18n\Time\LocalizedDateParser;
use Nata\Utility\Validation;

/**
 * Time element.
 */
class Time extends BaseTime {

/**
 * Format of the browser's input.
 */
    protected const HTML_FORMAT = 'H:i';

/**
 * Default time format.
 *
 * @var string
 */
    protected $_dateFormat = 'H:i';


/**
 * Validation: a time.
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        if (!Validation::time($value)) {
            return __('Must be a valid time in the format %s.', [$this->_dateFormat]);
        }
        return null;
    }

/**
 * Format: the time in the time format. An empty value stays empty
 * (strtotime('') is false, and date() would read it as 00:00), and a value
 * that is no time is shown as is.
 *
 * @param mixed $value Model value
 * @return mixed
 */
    protected function _formatValue($value) {
        if (is_object($value) && method_exists($value, 'format')) {
            return $value->format($this->_dateFormat);
        }
        if (is_string($value) && trim($value) !== '' && ($timestamp = strtotime($value)) !== false) {
            return date($this->_dateFormat, $timestamp);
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

        // The browser's input: its value in its format
        if ($this->native()) {
            $this->attributes()->set([
                'step' => $this->step(),
                'min' => $this->_htmlTime($this->_minTime ?? $this->_min),
                'max' => $this->_htmlTime($this->_maxTime ?? $this->_max),
            ]);
            return;
        }

        $this->attributes()
            ->set(array(
                'autocomplete' => 'off',
                'step' => $this->step(),
                'min' => $this->_min,
                'max' => $this->_max,
                'data' => array(
                    'autoclose' => true,
                    'format' => $this->_dateFormat,
                    'font-awesome' => true,
					'allowTimes' => $this->_allowTimes(),
                    //'min-time' => $this->_getMinTime(),
                    //'max-time' => $this->_getMaxTime()
                )
            ))
            ->addClass('form-datetimepicker');

    }

}
