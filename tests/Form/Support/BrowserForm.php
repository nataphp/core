<?php
/**
 * What a browser without JavaScript would post for some form HTML: the
 * successful controls in document order, each value as the browser keeps it
 * (a value a typed input cannot hold is dropped, as the browser drops it).
 *
 * Built after the HTML standard's "constructing the entry list" and the value
 * sanitization algorithms of each input type.
 */

namespace Nata\Test\Form\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

final class BrowserForm {

/**
 * The posted data, as PHP reads it ($_POST): names with brackets nested.
 *
 * @param string $html The fields' HTML (no <form> needed)
 * @return array
 */
    public static function post(string $html): array {
        $pairs = self::entries($html);
        $query = [];
        foreach ($pairs as [$name, $value]) {
            $query[] = rawurlencode($name) . '=' . rawurlencode($value);
        }
        parse_str(implode('&', $query), $data);

        return $data;
    }

/**
 * The entry list: [name, value] pairs in document order.
 *
 * @param string $html
 * @return array<int, array{0: string, 1: string}>
 */
    public static function entries(string $html): array {
        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><html><body><form>' . $html . '</form></body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($doc);
        $entries = [];
        foreach ($xpath->query('//input | //select | //textarea | //button') as $control) {
            /** @var DOMElement $control */
            $name = $control->getAttribute('name');
            if ($name === '' || self::isDisabled($control)) {
                continue;
            }
            $tag = strtolower($control->tagName);
            if ($tag === 'button') {
                continue; // only the submitter is posted, and none is pressed here
            }
            if ($tag === 'select') {
                foreach (self::selectedValues($control) as $value) {
                    $entries[] = [$name, $value];
                }
                continue;
            }
            if ($tag === 'textarea') {
                // The raw value with its line breaks normalized to CRLF on submit
                $value = preg_replace("/\r\n|\r|\n/", "\r\n", $control->textContent);
                $entries[] = [$name, $value];
                continue;
            }

            $type = strtolower($control->getAttribute('type') ?: 'text');
            if (in_array($type, ['submit', 'image', 'reset', 'button', 'file'], true)) {
                continue;
            }
            if (in_array($type, ['checkbox', 'radio'], true)) {
                if ($control->hasAttribute('checked')) {
                    $entries[] = [$name, $control->hasAttribute('value') ? $control->getAttribute('value') : 'on'];
                }
                continue;
            }
            $entries[] = [$name, self::sanitize($type, $control->getAttribute('value'), $control)];
        }

        return $entries;
    }

/**
 * A control is disabled by its attribute or by a disabled fieldset around it.
 */
    private static function isDisabled(DOMElement $control): bool {
        if ($control->hasAttribute('disabled')) {
            return true;
        }
        for ($node = $control->parentNode; $node instanceof DOMElement; $node = $node->parentNode) {
            if (strtolower($node->tagName) === 'fieldset' && $node->hasAttribute('disabled')) {
                return true;
            }
        }
        return false;
    }

/**
 * The values a select posts: its selected options, or, for a single select
 * shown as a drop-down with none selected, its first option that is not
 * disabled (what the browser shows and sends).
 *
 * @return string[]
 */
    private static function selectedValues(DOMElement $select): array {
        $options = [];
        foreach ($select->getElementsByTagName('option') as $option) {
            $options[] = $option;
        }
        $value = fn (DOMElement $o) => $o->hasAttribute('value') ? $o->getAttribute('value') : trim(preg_replace('/\s+/', ' ', $o->textContent));

        $selected = array_values(array_filter($options, fn ($o) => $o->hasAttribute('selected') && !$o->hasAttribute('disabled')));
        $multiple = $select->hasAttribute('multiple');
        if ($multiple) {
            return array_map($value, $selected);
        }
        if ($selected) {
            return [$value(end($selected))];
        }
        $size = (int)$select->getAttribute('size');
        if ($size <= 1) {
            foreach ($options as $option) {
                if (!$option->hasAttribute('disabled')) {
                    return [$value($option)];
                }
            }
        }
        return [];
    }

/**
 * The value sanitization algorithm of each input type.
 */
    private static function sanitize(string $type, string $value, DOMElement $control): string {
        switch ($type) {
            case 'text':
            case 'search':
            case 'tel':
            case 'password':
                return str_replace(["\r", "\n"], '', $value);
            case 'url':
            case 'email':
                return trim(str_replace(["\r", "\n"], '', $value), " \t\f");
            case 'number':
                return is_numeric($value) && preg_match('/^-?(\d+|\d*\.\d+)([eE][-+]?\d+)?$/', $value) ? $value : '';
            case 'range':
                if (is_numeric($value)) {
                    return $value;
                }
                $min = is_numeric($control->getAttribute('min')) ? (float)$control->getAttribute('min') : 0;
                $max = is_numeric($control->getAttribute('max')) ? (float)$control->getAttribute('max') : 100;
                return (string)($max < $min ? $min : $min + ($max - $min) / 2);
            case 'date':
                return self::validDate($value) ? $value : '';
            case 'month':
                return preg_match('/^\d{4,}-(0[1-9]|1[0-2])$/', $value) ? $value : '';
            case 'week':
                return preg_match('/^\d{4,}-W(0[1-9]|[1-4]\d|5[0-3])$/', $value) ? $value : '';
            case 'time':
                return preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d(\.\d{1,3})?)?$/', $value) ? $value : '';
            case 'datetime-local':
                if (preg_match('/^(\d{4,}-\d{2}-\d{2})[T ]([01]\d|2[0-3]):[0-5]\d(:[0-5]\d(\.\d{1,3})?)?$/', $value, $m) && self::validDate($m[1])) {
                    return str_replace(' ', 'T', $value);
                }
                return '';
            case 'color':
                return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : '#000000';
            default: // hidden and the rest keep the value as is
                return $value;
        }
    }

    private static function validDate(string $value): bool {
        if (!preg_match('/^(\d{4,})-(\d{2})-(\d{2})$/', $value, $m)) {
            return false;
        }
        return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
    }

}
