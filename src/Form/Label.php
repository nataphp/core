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

namespace Nata\Form;

use Closure;
use FormException;

/**
 * The label of an element: what it says and how, not its tag.
 *
 * The element makes it (from its `label` option: a text, an array of these
 * options, a Closure that gives the text, or a Label) and always has one:
 *
 * ```php
 * $element->label()->text(__('Name'))->suffix(__('(as on your ID)'));
 * $element->label()->required(false);   // no cue, though required
 * $element->label()->hidden(true);      // for screen readers only
 * ```
 *
 * The tag (`<label for>`, `<legend>`, `<span id>`) and its ids depend on the
 * control and the theme: \Nata\Form\Renderer decides them.
 */
class Label {

/**
 * Text: a string, a Closure (element, group row) that gives it, false (no
 * label) or null (none given).
 *
 * @var string|\Closure|false|null
 */
    protected $_text;

/**
 * Text before the label's text.
 *
 * @var string
 */
    protected $_prefix = '';

/**
 * Text after the label's text (before the cue).
 *
 * @var string
 */
    protected $_suffix = '';

/**
 * Show the required cue: null as the element is (required, showRequired).
 *
 * @var bool|null
 */
    protected $_required;

/**
 * Required cue.
 *
 * @var string
 */
    protected $_cue = '*';

/**
 * Cue of a field that is not required ("(optional)"): null as the theme
 * says (its `optionalCue`), false none.
 *
 * @var string|false|null
 */
    protected $_optional;

/**
 * Visually hidden (screen readers still read it).
 *
 * @var bool
 */
    protected $_hidden = false;

/**
 * Tooltip.
 *
 * @var \Nata\Form\Tooltip|null
 */
    protected $_tooltip;

/**
 * Id of the label's tag; null: the renderer's (`<id>-label`).
 *
 * @var string|null
 */
    protected $_id;

/**
 * Classes added to the theme's `label`.
 *
 * @var string
 */
    protected $_class = '';

/**
 * Element of the label.
 *
 * @var \Nata\Form\Element|null
 */
    protected $_element;

/**
 * Constructor.
 *
 * @param array $config text, prefix, suffix, required, cue, optional,
 *   hidden, tooltip, id, class
 * @param \Nata\Form\Element|null $element Element
 */
    public function __construct(array $config = [], ?Element $element = null) {
        $this->_element = $element;
        $this->set($config);
    }

/**
 * Set several options at once.
 *
 * @param array $config Options (keys of the constructor)
 * @return $this
 */
    public function set(array $config) {
        foreach ($config as $key => $value) {
            if (!in_array($key, ['text', 'prefix', 'suffix', 'required', 'cue', 'optional', 'hidden', 'tooltip', 'id', 'class'], true)) {
                throw new FormException(sprintf('Unknown label option "%s".', $key));
            }
            $this->{$key}($value);
        }
        return $this;
    }

/**
 * Get/set the element of the label.
 *
 * @param \Nata\Form\Element|null $element Element
 * @return $this|\Nata\Form\Element|null
 */
    public function element(?Element $element = null) {
        if (func_num_args() === 0) {
            return $this->_element;
        }
        $this->_element = $element;
        return $this;
    }

/**
 * Get/set the text. A Closure gets the element and its group row and gives
 * the text when it is read. False: no label.
 *
 * @param string|\Closure|false|null $text Text
 * @return $this|string|false|null
 */
    public function text($text = null) {
        if (func_num_args() === 0) {
            if ($this->_text instanceof Closure) {
                $this->_text = ($this->_text)($this->_element, $this->_element ? $this->_element->groupRow() : null);
            }
            return $this->_text;
        }
        $this->_text = $text;
        return $this;
    }

/**
 * Whether there is a text to show.
 *
 * @return bool
 */
    public function isEmpty(): bool {
        $text = $this->text();
        return $text === null || $text === false || $text === '';
    }

/**
 * Get/set the text before the label's.
 *
 * @param string|null $prefix Prefix
 * @return $this|string
 */
    public function prefix(?string $prefix = null) {
        if (func_num_args() === 0) {
            return $this->_prefix;
        }
        $this->_prefix = (string)$prefix;
        return $this;
    }

/**
 * Get/set the text after the label's (before the cue).
 *
 * @param string|null $suffix Suffix
 * @return $this|string
 */
    public function suffix(?string $suffix = null) {
        if (func_num_args() === 0) {
            return $this->_suffix;
        }
        $this->_suffix = (string)$suffix;
        return $this;
    }

/**
 * Get/set whether the required cue is shown: true, false, or null (as the
 * element: required, or showRequired).
 *
 * @param bool|null $required Show the cue
 * @return $this|bool|null
 */
    public function required(?bool $required = null) {
        if (func_num_args() === 0) {
            return $this->_required;
        }
        $this->_required = $required;
        return $this;
    }

/**
 * Whether the required cue is shown, the element asked when the label does
 * not say.
 *
 * @return bool
 */
    public function showsRequired(): bool {
        if ($this->_required !== null) {
            return $this->_required;
        }
        return $this->_element !== null && ($this->_element->isRequired() || $this->_element->showRequired());
    }

/**
 * Get/set the required cue.
 *
 * @param string|null $cue Cue
 * @return $this|string
 */
    public function cue(?string $cue = null) {
        if (func_num_args() === 0) {
            return $this->_cue;
        }
        $this->_cue = (string)$cue;
        return $this;
    }

/**
 * Get/set the cue of a field that is not required: a text, false (none) or
 * null (the theme's `optionalCue`).
 *
 * @param string|false|null $optional Cue
 * @return $this|string|false|null
 */
    public function optional($optional = null) {
        if (func_num_args() === 0) {
            return $this->_optional;
        }
        $this->_optional = $optional;
        return $this;
    }

/**
 * Get/set whether the label is visually hidden (read by screen readers).
 *
 * @param bool|null $hidden Hidden
 * @return $this|bool
 */
    public function hidden(?bool $hidden = null) {
        if (func_num_args() === 0) {
            return $this->_hidden;
        }
        $this->_hidden = (bool)$hidden;
        return $this;
    }

/**
 * Get/set the tooltip: a text, a Closure (tooltip, element, group row) that
 * fills it, a Tooltip, or false (none).
 *
 * @param string|\Closure|\Nata\Form\Tooltip|false|null $tooltip Tooltip
 * @return $this|\Nata\Form\Tooltip|null
 */
    public function tooltip($tooltip = null) {
        if (func_num_args() === 0) {
            return $this->_tooltip;
        }
        if ($tooltip === null || $tooltip === false || $tooltip === '') {
            $this->_tooltip = null;
        } elseif ($tooltip instanceof Tooltip) {
            $this->_tooltip = $tooltip;
        } elseif ($tooltip instanceof Closure) {
            $this->_tooltip = new Tooltip();
            $tooltip($this->_tooltip, $this->_element, $this->_element ? $this->_element->groupRow() : null);
        } else {
            $this->_tooltip = new Tooltip(['content' => (string)$tooltip]);
        }
        return $this;
    }

/**
 * Get/set the id of the label's tag (null: the renderer's).
 *
 * @param string|null $id Id
 * @return $this|string|null
 */
    public function id(?string $id = null) {
        if (func_num_args() === 0) {
            return $this->_id;
        }
        $this->_id = $id === '' ? null : $id;
        return $this;
    }

/**
 * Get/set classes added to the theme's `label`.
 *
 * @param string|null $class Classes
 * @return $this|string
 */
    public function class(?string $class = null) {
        if (func_num_args() === 0) {
            return $this->_class;
        }
        $this->_class = trim((string)$class);
        return $this;
    }

/**
 * The text ('' when there is none): `(string)$element->label()`.
 *
 * @return string
 */
    public function __toString(): string {
        return $this->isEmpty() ? '' : (string)$this->text();
    }

/**
 * As an array.
 *
 * @return array
 */
    public function toArray(): array {
        return [
            'text' => $this->isEmpty() ? null : (string)$this->text(),
            'prefix' => $this->_prefix,
            'suffix' => $this->_suffix,
            'required' => $this->showsRequired(),
            'cue' => $this->_cue,
            'hidden' => $this->_hidden,
            'tooltip' => $this->_tooltip ? $this->_tooltip->content() : null,
        ];
    }

}
