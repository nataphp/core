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
use Nata\Form\Theme;

/**
 * Phone: `<input type="tel">`, with the country prefix select before it.
 */
class Phone extends Input {

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $attrs['type'] = 'tel';
        $prefix = method_exists($element, 'prefix') ? $element->prefix() : null;
        if (!$prefix && !$this->hasAddons($element)) {
            return static::open('input', $attrs);
        }

        $attrs['class'] = static::classes($attrs['class'] ?? '', $theme->class('grouped'));
        $control = static::open('input', $attrs);

        if ($prefix) {
            $prefixAttrs = [];
            foreach ($prefix->attributes()->toArray() as $name => $value) {
                if ($name === 'data') {
                    foreach ((array)$value as $key => $data) {
                        $prefixAttrs['data-' . $key] = $data;
                    }
                    continue;
                }
                $prefixAttrs[$name] = $value;
            }
            $prefixAttrs['class'] = static::classes($theme->class('select'), $theme->class('grouped'), $prefixAttrs['class'] ?? '');
            $prefixAttrs['aria-label'] = $prefixAttrs['aria-label'] ?? __('Country code');
            unset($prefixAttrs['value']);
            $control = Select::select($prefix, $prefixAttrs) . $control;
        }

        return $this->addons($element, $control, $theme);
    }

}
