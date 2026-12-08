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

use DateTime;
use Nata\I18n\Time;
use Nata\I18n\Time\LocalizedDateParser;
use Nata\Utility\Validation;

/**
 * Date element.
 */
class Date extends BaseTime {

/**
 * Format of the browser's input.
 */
    protected const HTML_FORMAT = 'Y-m-d';

/**
 * Default date format.
 *
 * @var string
 */
    protected $_dateFormat = 'Y-m-d';


/**
 * Before render.
 *
 * @param \Nata\Event\Event $event Event instance
 * @return \Nata\Event\Event
 */
    public function beforeRender($event) {
        parent::beforeRender($event);

        // The browser's input: its value, min and max in its format
        if ($this->native()) {
            $this->attributes()->set([
                'min' => $this->_getMinDate('Y-m-d'),
                'max' => $this->_getMaxDate('Y-m-d'),
            ]);
            return;
        }

        $this->attributes()
            ->set(array(
                'autocomplete' => 'off',
                'data' => array(
                    'autoclose' => true,
                    'format' => $this->_dateFormat,
                    'font-awesome' => true,
                    'min-date' => $this->_getMinDate($this->_dateFormat),
                    'max-date' => $this->_getMaxDate($this->_dateFormat)
                )
            ))
            ->addClass('form-datetimepicker');

    }

/**
 * Validation: a date of the date format (the parse read a localized one), from minDate until maxDate.
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        $error = __('Must be a valid date in format %s.', [$this->_dateFormat]);
        if (!is_string($value) || !Validation::date($value, $this->_dateFormat, $this->_regex)) {
            return $error;
        }
        $time = $this->_toTime($value);
        if ($time === null) {
            return $error;
        }

        if ($this->maxDate()) {
            $maxDate = new Time($this->maxDate(), $this->timezone());
            $maxDate->timezone('UTC');
            if ($time->timestamp() > $maxDate->timestamp()) {
                return __('Date must be until %s.', $maxDate->format('Y-m-d'));
            }
        }
        if ($this->minDate()) {
            $minDate = new Time($this->minDate(), $this->timezone());
            $minDate->timezone('UTC');
            if ($time->timestamp() < $minDate->timestamp()) {
                return __('Date must be from %s.', $minDate->format('Y-m-d'));
            }
        }

        return null;
    }

/**
 * Whether the value is a date in the date format, as is.
 *
 * @param string $value Value
 * @return bool
 */
    protected function _isInDateFormat(string $value): bool {
        if (str_contains($value, "\0")) {
            return false; // createFromFormat() throws on a NUL
        }
        $exact = DateTime::createFromFormat('!' . $this->_dateFormat, $value);
        return $exact !== false && $exact->format($this->_dateFormat) === $value;
    }

/**
 * The date of a value: of the date format, never read again by new Time()
 * ("08/12/2026" of d/m/Y is not the US 12 August).
 *
 * @param string $value Value
 * @return \Nata\I18n\Time|null
 */
    protected function _toTime(string $value): ?Time {
        if ($this->_isInDateFormat($value)) {
            $value = DateTime::createFromFormat('!' . $this->_dateFormat, $value)->format('Y-m-d');
        }
        try {
            return new Time($value, $this->timezone());
        } catch (\Exception $e) {
            return null;
        }
    }

/**
 * Parse: a date of the user's locale ("08/12/2026" is 8 December in pt)
 * in the date format. One in the date format, or of a custom regex, as is.
 *
 * @param mixed $value Submitted value
 * @return mixed
 */
    protected function _parseValue($value) {
        if (!is_string($value) || $this->_regex !== null || $this->_isInDateFormat($value)) {
            return $value;
        }
        $parsed = LocalizedDateParser::parseToTime($value, null, $this->timezone());
        return $parsed !== null ? $parsed->format($this->_dateFormat) : $value;
    }

/**
 * Format: the date in the date format.
 *
 * @param mixed $value Model value
 * @return mixed
 */
    protected function _formatValue($value) {
        if ($value === '' || (is_string($value) && $this->_isInDateFormat($value))) {
            return $value;
        }
        return $this->_formatDate($value, $this->_dateFormat);
    }

}
