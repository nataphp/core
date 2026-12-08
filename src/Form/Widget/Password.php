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
 * Password input, with the button that shows it (`show`).
 *
 * With `autocomplete="off"` a hidden decoy password input comes first, so the
 * browser does not fill the real one.
 */
class Password extends Input {

/**
 * Eye icons of the show/hide button. Sized and coloured by their own
 * attributes, and switched with `hidden` on their `span`, so they need no
 * CSS of the app.
 *
 * @var string
 */
    protected const ICON_SHOW = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>';

    protected const ICON_HIDE = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>';

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        $attrs['type'] = 'password';
        // Never the password back into the page (a refused form shown again)
        unset($attrs['value']);
        $show = method_exists($element, 'show') && $element->show();
        $grouped = $show || $this->hasAddons($element);
        if ($grouped) {
            $attrs['class'] = static::classes($attrs['class'] ?? '', $theme->class('grouped'));
        }

        $html = '';
        if (($attrs['autocomplete'] ?? null) === 'off') {
            $html .= static::open('input', ['type' => 'password', 'class' => 'hidden', 'tabindex' => '-1', 'aria-hidden' => 'true', 'autocomplete' => 'off']);
        }
        $html .= static::open('input', $attrs);

        if (!$grouped) {
            return $html;
        }

        $toggle = '';
        if ($show) {
            $toggle = static::tag('button', [
                'type' => 'button',
                'class' => static::classes($theme->class('password.toggle'), 'btn-nata-form-toggle-show-password'),
                'aria-label' => __('Show password'),
                'aria-controls' => $attrs['id'] ?? null,
                'aria-pressed' => 'false',
                'data-label-show' => __('Show password'),
                'data-label-hide' => __('Hide password'),
            ], static::tag('span', ['class' => 'nata-form-show-password-icon'], static::ICON_SHOW)
                . static::tag('span', ['class' => 'nata-form-hide-password-icon', 'hidden' => true], static::ICON_HIDE));
        }

        return $this->addons($element, $html, $theme, $toggle, static::classes($theme->class('password.group'), 'nata-form-input-group'));
    }

}
