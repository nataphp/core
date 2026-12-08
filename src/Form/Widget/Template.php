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
use Nata\Form\Renderer;
use Nata\Form\Theme;

/**
 * A control written in Smarty: the theme's `widget/<name>.tpl`.
 *
 * The template gets `$element`, `$field` (without the control), `$options`
 * (widget options) and `$attrs` (the control's attributes as HTML); also
 * `$attributes`, the same as an array.
 */
class Template extends Widget {

/**
 * Widget name.
 *
 * @var string
 */
    protected $_name;

/**
 * Template file.
 *
 * @var string
 */
    protected $_file;

/**
 * Constructor.
 *
 * @param string $name Widget name
 * @param string $file Absolute path of the template
 */
    public function __construct(string $name, string $file) {
        $this->_name = $name;
        $this->_file = $file;
    }

/**
 * Class key: the widget's name, or the core widget's when the template
 * replaces one of the core ('select', 'textarea'…).
 *
 * @inheritDoc
 */
    public function classKey(Element $element): string {
        $core = $this->_core();
        return $core ? $core->classKey($element) : $this->_name;
    }

/**
 * @inheritDoc
 */
    public function labelable(Element $element): bool {
        $core = $this->_core();
        return $core ? $core->labelable($element) : true;
    }

/**
 * @inheritDoc
 */
    public function group(Element $element): bool {
        $core = $this->_core();
        return $core ? $core->group($element) : false;
    }

/**
 * @inheritDoc
 */
    public function textConstraints(Element $element): bool {
        $core = $this->_core();
        return $core ? $core->textConstraints($element) : false;
    }

/**
 * @inheritDoc
 */
    public function render(Element $element, array $attrs, array $options, Theme $theme): string {
        return Renderer::fetch($this->_file, [
            'element' => $element,
            'field' => Renderer::currentField() ?? [],
            'options' => $options,
            'attrs' => static::attrs($attrs),
            'attributes' => $attrs,
            'theme' => $theme,
        ]);
    }

/**
 * The core widget of the same name, if any.
 *
 * @return \Nata\Form\Widget\Widget|null
 */
    protected function _core(): ?Widget {
        static $core = [];
        if (!array_key_exists($this->_name, $core)) {
            $classes = [
                'input' => Input::class, 'textarea' => Textarea::class, 'editor' => Textarea::class,
                'select' => Select::class, 'checkbox' => Checkboxes::class, 'checkboxes' => Checkboxes::class,
                'radio' => Radios::class, 'radios' => Radios::class, 'toggle' => Toggle::class,
                'password' => Password::class, 'phone' => Phone::class, 'search' => Search::class,
                'range' => Range::class, 'upload' => Upload::class, 'rating' => Rating::class,
                'static_text' => StaticText::class, 'hidden' => Hidden::class,
            ];
            $core[$this->_name] = isset($classes[$this->_name]) ? new $classes[$this->_name]() : null;
        }
        return $core[$this->_name];
    }

}
