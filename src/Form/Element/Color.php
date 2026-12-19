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

use InvalidArgumentException;
use Nata\Utility\Validation;

/**
 * Color element: a text input with the hexadecimal colour (#rrggbb) and the
 * core's picker (nata.form.js), or the browser's with
 * `'attrs' => ['type' => 'color']`.
 */
class Color extends Input {

/**
 * Colours offered under the picker (#rrggbb).
 *
 * @var array<int, string>
 */
    protected $_swatches = [];


/**
 * Pseudo-constructor.
 *
 * @param array $config Configuration (`swatches`: a list of colours)
 * @return void
 */
    public function initialize($config) {
        $config += [
            'swatches' => null,
        ];

        if ($config['swatches'] !== null) {
            $this->swatches($config['swatches']);
        }

        parent::initialize($config);
    }

/**
 * Get/Set the colours offered under the picker.
 *
 * @param array<int, string>|null $swatches Colours (#rgb or #rrggbb)
 * @return $this|array<int, string>
 * @throws \InvalidArgumentException When a colour is not hexadecimal
 */
    public function swatches(?array $swatches = null) {
        if ($swatches === null) {
            return $this->_swatches;
        }

        $list = [];
        foreach ($swatches as $swatch) {
            $hex = is_string($swatch) ? static::normalize($swatch) : null;
            if ($hex === null) {
                throw new InvalidArgumentException(sprintf('Color swatch %s is not a hexadecimal colour (#rrggbb).', var_export($swatch, true)));
            }
            $list[] = $hex;
        }
        $this->_swatches = array_values(array_unique($list));

        return $this;
    }

/**
 * A hexadecimal colour as `#rrggbb` in lowercase (`#F00`, `f00` and
 * `#FF0000` are `#ff0000`), or null when it is not one.
 *
 * @param string $value Colour
 * @return string|null
 */
    public static function normalize(string $value): ?string {
        $value = strtolower(trim($value));
        if (!preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/', $value, $m)) {
            return null;
        }
        $hex = $m[1];
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return '#' . $hex;
    }

/**
 * Parse: the colour as typed (`F00`, `#f00`…) to `#rrggbb`; anything else
 * is kept, for the validation to refuse it.
 *
 * @param mixed $value Submitted value
 * @return mixed
 */
    protected function _parseValue($value) {
        return is_string($value) ? (static::normalize($value) ?? $value) : $value;
    }

/**
 * Format: a stored `#F00` or `#FF0000` is shown as `#ff0000`.
 *
 * @param mixed $value Model value
 * @return mixed
 */
    protected function _formatValue($value) {
        return is_string($value) ? (static::normalize($value) ?? $value) : $value;
    }

/**
 * Validation: a hexadecimal color (#000, #000000).
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        if (!Validation::custom($value, '/^#(?:[0-9a-fA-F]{3}){1,2}$/i')) {
            return __('It must be a valid hexadecimal color code (ex: #000000).');
        }
        return null;
    }

/**
 * Before render.
 *
 * @param \Nata\Event\Event $event Event instance
 * @return void
 */
    public function beforeRender($event) {
        parent::beforeRender($event);

        $attrs = $this->attributes();
        if ($attrs->get('type') === 'color') {
            return;
        }
        $attrs->set('data-nata-color', true)
            ->set('autocomplete', $attrs->get('autocomplete') ?? 'off')
            ->set('spellcheck', $attrs->get('spellcheck') ?? 'false')
            ->set('maxlength', $attrs->get('maxlength') ?? 7);
        if ($this->_swatches) {
            $attrs->set('data-swatches', json_encode($this->_swatches));
        }
    }

}
