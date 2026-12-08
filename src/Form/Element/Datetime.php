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
use Nata\I18n\Time;
use Nata\I18n\Time\LocalizedDateParser;

/**
 * Datetimelocal element.
 */
class Datetime extends BaseTime {

/**
 * Format of the browser's input.
 */
    protected const HTML_FORMAT = 'Y-m-d\TH:i';


/**
 * Validation: a date and time (the parse read it in the user's locale) of the format.
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        if (!($value instanceof Time)) {
            return __('Must be a valid date and time in the format %s.', [$this->_dateFormat]);
        }
        if (!Validation::datetime((string)$this->_submittedValue, $this->_dateFormat, $this->_match)) {
            return __('Must be a valid date and time format.');
        }
        return null;
    }

/**
 * Parse: the date and time of the user's locale, a Time.
 *
 * @param mixed $value Submitted value
 * @return mixed
 */
    protected function _parseValue($value) {
        if (!is_string($value)) {
            return $value;
        }
        return LocalizedDateParser::parseToTime($value, null, $this->timezone()) ?? $value;
    }

/**
 * Format: in the date format and the element's timezone.
 *
 * @param mixed $value Model value
 * @return mixed
 */
    protected function _formatValue($value) {
        return $value === '' ? $value : $this->_formatDate($value, $this->_dateFormat, $this->_timezone);
    }

/**
 * Before render.
 *
 * @param \Nata\Event\Event $event Event instance
 */
    public function beforeRender($event) {
        parent::beforeRender($event);

        // The browser's input: its value, min and max in its format
        if ($this->native()) {
            $this->attributes()->set([
                'step' => $this->step(),
                'min' => $this->_getMinDate('Y-m-d\TH:i'),
                'max' => $this->_getMaxDate('Y-m-d\TH:i'),
            ]);
            $this->widgetType('datetimelocal');
            return;
        }

        $this->attributes()
            ->set([
                'autocomplete' => 'off',
                'step' => $this->step(),
                'data' => [
                    'autoclose' => true,
                    'format' => $this->_dateFormat,
                    'font-awesome' => true,
                    'allowTimes' => $this->_allowTimes(),
                    'min-date' => $this->_getMinDate('Y-m-d'),
                    'max-date' => $this->_getMaxDate('Y-m-d'),
                    'min-time' => $this->_getMinTime('H:i'),
                    'max-time' => $this->_getMaxTime('H:i')
                ]
            ])
            ->addClass('form-datetimepicker');

        $this->widgetType('datetimelocal');
    }

}
