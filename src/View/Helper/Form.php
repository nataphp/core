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
 * @since         NataPHP 1.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\View\Helper;

use FormException;
use Nata\Form\Button;
use Nata\Form\Element;
use Nata\Form\Fieldset;
use Nata\Form\Form as FormInstance;
use Nata\Form\FormRegistry;
use Nata\Form\Group;
use Nata\Form\Renderer;
use Nata\Form\Widget\Widget;
use Nata\View\Helper;

/**
 * Renders forms in templates. The form (validation) knows nothing of the
 * design: the theme, the layout and the classes are chosen here.
 *
 * ```smarty
 * {Form->open form='Users' theme='daisyui' layout='horizontal'}
 * {Form->field name='email'}
 * {Form->field name='name' class='input-lg' label='placeholder'}
 * {Form->control name='status'}  {Form->label name='status'}  {Form->error name='status'}
 * {Form->fields}
 * {Form->buttons}
 * {Form->close}
 *
 * {Form->render form='Users'}
 * ```
 *
 * What it remembers (the fields already rendered, the hidden fields) belongs
 * to each {Form->open} … {Form->close}, not to the form's name.
 *
 * @see src/Form/README.md
 */
class Form extends Helper {

/**
 * Render options a template can give to field, control, fields…
 *
 * @var array<int, string>
 */
    protected static $_renderOptions = [
        'class', 'replace_class', 'attrs', 'label', 'description', 'placeholder',
        'layout', 'field_class', 'widget', 'widget_options', 'show_required', 'theme',
    ];

/**
 * Open forms, innermost last.
 *
 * @var array<int, array>
 */
    protected $_openings = [];

/**
 * Deprecations already reported, per template.
 *
 * @var array<string, bool>
 */
    protected static $_deprecated = [];

/**
 * `<form>` with its attributes; starts the theme and layout of its fields.
 *
 * Params: form (name or instance; default: the template's `$form`), config,
 * theme, layout, class (added), attrs (`false` removes one).
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function open($params, $smarty = null) {
        $params = (array)$params;

        // 2.x: {Form->open fieldset='…'}
        if (!empty($params['fieldset'])) {
            $fieldset = $this->_fieldset($this->_form($params), (string)$params['fieldset']);
            return $fieldset === null ? '<fieldset>' : '<fieldset ' . (clone $fieldset->attributes())->set(['title' => $fieldset->title()]) . '>';
        }

        $form = $this->_form($params);
        if ($form === null) {
            throw new FormException('{Form->open} without a form: give form=\'…\' or set $form in the template.');
        }
        if (!empty($params['config'])) {
            $form->config($params['config']);
        }

        Renderer::push($params['theme'] ?? null, $params['layout'] ?? null);

        $attrs = clone $form->attributes();
        $attrs->set('data-nata-form-theme', Renderer::theme()->name());
        if (!empty($params['layout'])) {
            $attrs->addClass('form-' . $params['layout']);
        }
        if (!empty($params['class'])) {
            $attrs->addClass(Widget::classes($params['class']));
        }
        foreach ((array)($params['attrs'] ?? []) as $name => $value) {
            if ($name === 'class') {
                $attrs->addClass(Widget::classes($value));
            } elseif (($value === false || $value === null) && strpos((string)$name, 'data-') !== 0) {
                $attrs->remove($name);
            } else {
                $attrs->set($name, $value);
            }
        }
        $attrs->addData('detect-changes', $form->config('detectChanges'));

        $previous = $smarty ? $smarty->getTemplateVars('form') : null;
        if ($smarty) {
            $smarty->assign('form', $form);
        }

        $this->_openings[] = [
            'form' => $form,
            'rendered' => [],
            'all' => false,
            'previous' => $previous,
        ];

        return '<form ' . $attrs . '>' . $this->_formError($form);
    }

/**
 * The box of the form's own error ($form->error()), at the top of the form.
 * Always there, empty and hidden when there is no error, so the form
 * scripts can fill it from the JSON response: keep `[data-nata-form-error]`
 * and `[data-nata-form-error-message]`.
 *
 * @param \Nata\Form\Form $form Form
 * @return string
 */
    protected function _formError(FormInstance $form) {
        $error = (string)$form->error();
        $class = Widget::classes('nata-form-error', $error !== '' ? 'nata-form-error--visible' : '', Renderer::theme()->class('formError'));

        return '<div id="form-' . h($form->id()) . '-error" class="' . h($class) . '" role="alert" data-nata-form-error>'
            . '<span data-nata-form-error-message>' . h($error) . '</span></div>';
    }

/**
 * The hidden fields not rendered in this opening (the CSRF token among them)
 * and `</form>`.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function close($params = [], $smarty = null) {
        $params = (array)$params;

        // 2.x: {Form->close fieldset='…'}
        if (!empty($params['fieldset'])) {
            return '</fieldset>';
        }

        $opening = array_pop($this->_openings);
        if ($opening === null) {
            // 2.x: {Form->close form='…'} without {Form->open}
            $form = !empty($params['form']) ? $this->_form($params) : null;
            if ($form === null) {
                return '';
            }
            return $this->_hidden($form, null) . '</form>';
        }

        try {
            $html = $opening['all'] ? '' : $this->_hidden($opening['form'], $opening);
        } finally {
            Renderer::pop();
            if ($smarty) {
                if ($opening['previous'] === null) {
                    $smarty->clearAssign('form');
                } else {
                    $smarty->assign('form', $opening['previous']);
                }
            }
        }

        return $html . '</form>';
    }

/**
 * A whole field: label, control, description, error, in the theme's layout.
 *
 * Params: name (`email`, `group.0.field`), form, and the render options.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function field($params, $smarty = null) {
        $params = (array)$params;
        $element = $this->_elementOf($params, $smarty);
        if ($element === null) {
            return '';
        }
        $this->_rendered($element);
        return $element->render($this->_options($params, $smarty));
    }

/**
 * The control only (input, select…).
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function control($params, $smarty = null) {
        $params = (array)$params;
        $element = $this->_elementOf($params, $smarty);
        if ($element === null) {
            return '';
        }
        $this->_rendered($element);
        return $element->control($this->_options($params, $smarty));
    }

/**
 * The label of a field, for a hand-made layout.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function label($params, $smarty = null) {
        $params = (array)$params;
        $element = $this->_elementOf($params, $smarty);
        if ($element === null) {
            return '';
        }
        $field = $element->fieldData($this->_options($params, $smarty));
        if ($field['label'] === '') {
            return '';
        }

        $required = $field['required']
            ? '<span class="' . Widget::h($field['requiredClass']) . '" aria-hidden="true">' . $field['requiredCue'] . '</span> '
            : '';
        $attrs = trim($field['labelAttrs'] . ($field['labelClass'] !== '' ? ' class="' . Widget::h($field['labelClass']) . '"' : ''));

        return '<' . $field['labelTag'] . ($attrs !== '' ? ' ' . $attrs : '') . '>' . $required . $field['label'] . '</' . $field['labelTag'] . '>';
    }

/**
 * The error box of a field (always there, empty without error: the scripts
 * fill it).
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function error($params, $smarty = null) {
        $params = (array)$params;
        $element = $this->_elementOf($params, $smarty);
        if ($element === null) {
            return '';
        }
        $field = $element->fieldData($this->_options($params, $smarty));

        return '<div id="' . Widget::h($field['errorId']) . '" class="' . Widget::h($field['errorClass']) . '">'
            . '<span data-nata-form-error-message>' . $field['error'] . '</span></div>';
    }

/**
 * Several fields: the ones named (`names='a,b'`), or every field, group and
 * fieldset not yet rendered in this opening.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function fields($params = [], $smarty = null) {
        $params = (array)$params;
        $names = $this->_names($params['names'] ?? $params['fields'] ?? null);
        $options = $this->_options($params, $smarty);
        $form = $this->_form($params);
        if ($form === null) {
            return '';
        }

        if ($names !== null) {
            $html = '';
            foreach ($names as $name) {
                $element = $this->_element($form, $name);
                if ($element !== null) {
                    $this->_rendered($element, $form);
                    $html .= $element->render($options);
                }
            }
            return $html;
        }

        $opening = $this->_opening($form);
        $done = $opening === null ? [] : $this->_openings[$opening]['rendered'];

        Renderer::push(null, null, $options);
        try {
            $html = $this->_rest($form->elements(), $done, $form);
            foreach ($form->groups()->get() as $name => $group) {
                if (!isset($done['group:' . spl_object_id($group)])) {
                    $this->_rendered($group, $form);
                    $html .= $group->render();
                }
            }
            foreach ($form->fieldsets()->get() as $fieldset) {
                if (isset($done['fieldset:' . spl_object_id($fieldset)])) {
                    continue;
                }
                // A fieldset not touched yet keeps its wrapper; one in progress, the rest of its fields
                if ($this->_touched($fieldset, $done)) {
                    $html .= $this->_rest($fieldset->elements(), $done, $form);
                    foreach ($fieldset->groups()->get() as $group) {
                        if (!isset($done['group:' . spl_object_id($group)])) {
                            $this->_rendered($group, $form);
                            $html .= $group->render();
                        }
                    }
                } else {
                    $html .= $fieldset->render();
                    $this->_renderedAll($fieldset->elements(), $form);
                }
                $this->_rendered($fieldset, $form);
            }
        } finally {
            Renderer::pop();
        }

        return $html;
    }

/**
 * A group of rows (`staff_entries`); the render options go to its fields.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function group($params, $smarty = null) {
        $params = (array)$params;
        $form = $this->_form($params);
        $html = '';
        foreach ((array)$this->_names($params['name'] ?? $params['group'] ?? $params['groups'] ?? null) as $name) {
            $group = $form === null ? null : $this->_group($form, $name);
            if ($group === null) {
                continue;
            }
            $this->_rendered($group, $form);
            $html .= $this->_within($this->_options($params, $smarty), fn() => $group->render());
        }
        return $html;
    }

/**
 * A fieldset with its fields.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function fieldset($params, $smarty = null) {
        $params = (array)$params;
        $form = $this->_form($params);
        $html = '';
        foreach ((array)$this->_names($params['name'] ?? $params['fieldset'] ?? $params['fieldsets'] ?? null) as $name) {
            $fieldset = $form === null ? null : $this->_fieldset($form, $name);
            if ($fieldset === null) {
                continue;
            }
            $this->_rendered($fieldset, $form);
            $this->_renderedAll($fieldset->elements(), $form);
            $html .= $this->_within($this->_options($params, $smarty), fn() => $fieldset->render());
        }
        return $html;
    }

/**
 * The form's buttons (all, or `names='save,cancel'`).
 *
 * Params: class, replace_class, attrs.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function buttons($params = [], $smarty = null) {
        $params = (array)$params;
        $form = $this->_form($params);
        if ($form === null) {
            return '';
        }
        $names = $this->_names($params['names'] ?? $params['name'] ?? $params['button'] ?? $params['buttons'] ?? null);
        $buttons = $form->buttons()->get($names === null || $names === ['*'] ? null : $names);
        $options = $this->_options($params, $smarty);

        $html = '';
        foreach ((array)$buttons as $button) {
            $html .= $this->_button($form, $button, $options);
        }
        return $html;
    }

/**
 * One button.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function button($params, $smarty = null) {
        return $this->buttons((array)$params, $smarty);
    }

/**
 * The Element, for what the helper does not do (`assign=el`).
 *
 * @param array $params Smarty parameters
 * @return \Nata\Form\Element|null
 */
    public function element($params) {
        return $this->_elementOf((array)$params, null);
    }

/**
 * The whole form, open to close.
 *
 * The 2.x selections (`field=`, `fields=`, `group=`, `fieldset=`, `button=`,
 * `types=`) still work, as field/fields/group/fieldset/buttons, and are
 * reported as deprecated once per template.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return string
 */
    public function render($params = [], $smarty = null) {
        $params = (array)$params;

        if (!empty($params['button']) || !empty($params['buttons'])) {
            $this->_deprecated($smarty, 'render button=', '{Form->button name=…} or {Form->buttons}');
            return $this->buttons(['names' => $params['button'] ?? $params['buttons']] + $params, $smarty);
        }
        if (!empty($params['field']) || !empty($params['fields']) || !empty($params['types'])) {
            $this->_deprecated($smarty, 'render field=', '{Form->field name=…} or {Form->fields names=…}');
            $form = $this->_form($params);
            if ($form === null) {
                return '';
            }
            $names = (array)$this->_withTypes($form, $this->_names($params['field'] ?? $params['fields'] ?? null), $params['types'] ?? null);
            unset($params['field'], $params['fields'], $params['types']);
            return $this->fields(['names' => $names] + $params, $smarty);
        }
        if (!empty($params['group']) || !empty($params['groups'])) {
            $this->_deprecated($smarty, 'render group=', '{Form->group name=…}');
            return $this->group($params, $smarty);
        }
        if (!empty($params['fieldset']) || !empty($params['fieldsets'])) {
            $this->_deprecated($smarty, 'render fieldset=', '{Form->fieldset name=…}');
            return $this->fieldset($params, $smarty);
        }

        $html = $this->open($params, $smarty);
        $form = end($this->_openings)['form'];
        $html .= $form->render();
        $this->_openings[array_key_last($this->_openings)]['all'] = true;
        $html .= $this->close([], $smarty);

        return $html;
    }

/**
 * Instances of the form (2.x): the form, or its fields, groups, fieldsets or
 * buttons named.
 *
 * @param array $params Smarty parameters
 * @return mixed
 */
    public function get($params = []) {
        $params = (array)$params;
        $form = $this->_form($params);
        if ($form === null) {
            return null;
        }

        $find = null;
        if ($names = $this->_names($params['button'] ?? $params['buttons'] ?? null)) {
            $find = fn($name) => $form->buttons()->get($name);
        } elseif ($names = $this->_withTypes($form, $this->_names($params['field'] ?? $params['fields'] ?? null), $params['types'] ?? $params['type'] ?? null)) {
            $find = fn($name) => $this->_element($form, $name);
        } elseif ($names = $this->_names($params['group'] ?? $params['groups'] ?? null)) {
            $find = fn($name) => $this->_group($form, $name);
        } elseif ($names = $this->_names($params['fieldset'] ?? $params['fieldsets'] ?? null)) {
            $find = fn($name) => $this->_fieldset($form, $name);
        }
        if ($find === null) {
            return $form;
        }

        $instances = [];
        foreach ($names as $name) {
            $instance = $find($name);
            if ($instance !== null) {
                $instances[$name] = $instance;
            }
        }
        return !empty($params['first']) ? (array_shift($instances) ?? null) : $instances;
    }

/**
 * Names plus those of the elements of some types (`types='select,hidden'`).
 *
 * @param \Nata\Form\Form $form Form
 * @param array|null $names Names
 * @param mixed $types Types
 * @return array|null
 */
    protected function _withTypes(FormInstance $form, ?array $names, $types) {
        foreach ((array)$this->_names($types) as $type) {
            $collections = [$form->elements()];
            foreach ($form->fieldsets()->get() as $fieldset) {
                $collections[] = $fieldset->elements();
            }
            foreach ($collections as $elements) {
                $names = array_merge((array)$names, (array)$elements->typeMap($type));
            }
        }
        return $names ? array_values(array_unique($names)) : null;
    }

/**
 * Whether the instances asked by get() exist.
 *
 * @param array $params Smarty parameters
 * @return bool
 */
    public function has($params = []) {
        return !empty($this->get($params));
    }

/**
 * The form's referer URL.
 *
 * @param array $params Smarty parameters
 * @return string|null
 */
    public function refererUrl($params = []) {
        $form = $this->_form((array)$params);
        $refererUrl = $form === null ? null : $form->refererUrl();
        return $refererUrl ? $this->getRouteUrl($refererUrl) : $refererUrl;
    }

/**
 * The form of a call: `form=` (name or instance), the innermost open one, or
 * the template's `$form`.
 *
 * @param array $params Smarty parameters
 * @return \Nata\Form\Form|null
 */
    protected function _form(array $params) {
        if (!empty($params['form'])) {
            if ($params['form'] instanceof FormInstance) {
                return $params['form'];
            }
            return FormRegistry::get($params['form'], (array)($params['config'] ?? []));
        }
        if ($this->_openings) {
            return end($this->_openings)['form'];
        }
        $form = $this->_view->get('form');
        return $form instanceof FormInstance ? $form : null;
    }

/**
 * Index of the innermost opening of a form.
 *
 * @param \Nata\Form\Form $form Form
 * @return int|null
 */
    protected function _opening(FormInstance $form) {
        for ($i = count($this->_openings) - 1; $i >= 0; $i--) {
            if ($this->_openings[$i]['form'] === $form) {
                return $i;
            }
        }
        return null;
    }

/**
 * Count an instance as rendered in the form's opening.
 *
 * @param object $instance Element, Group or Fieldset
 * @param \Nata\Form\Form|null $form Form (default: the element's)
 * @return void
 */
    protected function _rendered($instance, ?FormInstance $form = null) {
        $form = $form ?? ($instance instanceof Element ? $instance->form() : null);
        $opening = $form === null ? null : $this->_opening($form);
        if ($opening === null) {
            return;
        }
        $kind = $instance instanceof Group ? 'group' : ($instance instanceof Fieldset ? 'fieldset' : 'element');
        $this->_openings[$opening]['rendered'][$kind . ':' . spl_object_id($instance)] = true;
    }

/**
 * Count every element of a collection as rendered.
 *
 * @param \Nata\Form\ElementCollection $elements Elements
 * @param \Nata\Form\Form $form Form
 * @return void
 */
    protected function _renderedAll($elements, FormInstance $form) {
        foreach ($elements->get() as $element) {
            $this->_rendered($element, $form);
        }
    }

/**
 * Whether some element of a fieldset was rendered.
 *
 * @param \Nata\Form\Fieldset $fieldset Fieldset
 * @param array $done Rendered keys
 * @return bool
 */
    protected function _touched(Fieldset $fieldset, array $done) {
        foreach ($fieldset->elements()->get() as $element) {
            if (isset($done['element:' . spl_object_id($element)])) {
                return true;
            }
        }
        return false;
    }

/**
 * Render the elements of a collection not rendered yet, by rows.
 *
 * @param \Nata\Form\ElementCollection $elements Elements
 * @param array $done Rendered keys
 * @param \Nata\Form\Form $form Form
 * @return string
 */
    protected function _rest($elements, array $done, FormInstance $form) {
        $skip = [];
        foreach ($elements->get() as $name => $element) {
            if (isset($done['element:' . spl_object_id($element)])) {
                $skip[] = $name;
            } else {
                $this->_rendered($element, $form);
            }
        }
        return $elements->render([], $skip);
    }

/**
 * Hidden fields of a form not rendered in an opening.
 *
 * @param \Nata\Form\Form $form Form
 * @param array|null $opening Opening
 * @return string
 */
    protected function _hidden(FormInstance $form, ?array $opening) {
        $collections = [$form->elements()];
        foreach ($form->fieldsets()->get() as $fieldset) {
            $collections[] = $fieldset->elements();
        }

        $html = '';
        foreach ($collections as $elements) {
            foreach ($elements->get() as $element) {
                if ($opening !== null && isset($opening['rendered']['element:' . spl_object_id($element)])) {
                    continue;
                }
                if (Renderer::widgetName($element) === 'hidden') {
                    $html .= $element->render();
                }
            }
        }
        return $html;
    }

/**
 * The element a call names.
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return \Nata\Form\Element|null
 */
    protected function _elementOf(array $params, $smarty) {
        $name = $params['name'] ?? $params['field'] ?? null;
        if ($name === null || $name === '') {
            return null;
        }
        $form = $this->_form($params);
        return $form === null ? null : $this->_element($form, (string)$name);
    }

/**
 * Find an element: of the form, of one of its fieldsets, or of a group row
 * (`group.0.field`).
 *
 * @param \Nata\Form\Form $form Form
 * @param string $name Name
 * @return \Nata\Form\Element|null
 */
    protected function _element(FormInstance $form, string $name) {
        if ($form->elements()->has($name)) {
            return $form->elements()->get($name);
        }
        foreach ($form->fieldsets()->get() as $fieldset) {
            if ($fieldset->elements()->has($name)) {
                return $fieldset->elements()->get($name);
            }
        }

        $parts = explode('.', $name);
        if (count($parts) >= 3 && ctype_digit($parts[1])) {
            $group = $this->_group($form, array_shift($parts));
            $row = $group === null ? null : $group->rows((int)array_shift($parts));
            $field = implode('.', $parts);
            if ($row !== null && $row->elements()->has($field)) {
                return $row->elements()->get($field);
            }
        }
        return null;
    }

/**
 * Find a group of the form or of one of its fieldsets.
 *
 * @param \Nata\Form\Form $form Form
 * @param string $name Name
 * @return \Nata\Form\Group|null
 */
    protected function _group(FormInstance $form, string $name) {
        if ($form->groups()->has($name)) {
            return $form->groups()->get($name);
        }
        foreach ($form->fieldsets()->get() as $fieldset) {
            if ($fieldset->groups()->has($name)) {
                return $fieldset->groups()->get($name);
            }
        }
        return null;
    }

/**
 * Find a fieldset.
 *
 * @param \Nata\Form\Form $form Form
 * @param string $name Name
 * @return \Nata\Form\Fieldset|null
 */
    protected function _fieldset(FormInstance $form, string $name) {
        return $form->fieldsets()->has($name) ? $form->fieldsets()->get($name) : null;
    }

/**
 * Render a button: a submit gets the form's id in `form=`.
 *
 * @param \Nata\Form\Form $form Form
 * @param \Nata\Form\Button $button Button
 * @param array $options Render options
 * @return string
 */
    protected function _button(FormInstance $form, Button $button, array $options) {
        if ($button->type() === 'submit' && !isset($options['attrs']['form'])) {
            $options['attrs'] = ['form' => $form->attributes()->get('id')] + (array)($options['attrs'] ?? []);
        }
        return $button->render($options);
    }

/**
 * Render with options inherited by the fields inside (a group, a fieldset).
 *
 * @param array $options Render options
 * @param callable $render Render
 * @return string
 */
    protected function _within(array $options, callable $render) {
        Renderer::push($options['theme'] ?? null, $options['layout'] ?? null, $options);
        try {
            return (string)$render();
        } finally {
            Renderer::pop();
        }
    }

/**
 * The render options of a call (2.x `add_class` is added to `class`).
 *
 * @param array $params Smarty parameters
 * @param \Smarty_Internal_Template|null $smarty Template
 * @return array
 */
    protected function _options(array $params, $smarty) {
        $options = [];
        foreach (static::$_renderOptions as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $options[$key] = $params[$key];
            }
        }
        if (!empty($params['add_class'])) {
            $this->_deprecated($smarty, 'add_class=', 'class=');
            $options['class'] = Widget::classes($options['class'] ?? '', $params['add_class']);
        }
        return $options;
    }

/**
 * Names given as a list or as 'a, b'; null when none.
 *
 * @param mixed $names Names
 * @return array|null
 */
    protected function _names($names) {
        if ($names === null || $names === '' || $names === false || $names === []) {
            return null;
        }
        if (is_string($names)) {
            $names = $names === '*' ? ['*'] : explode(',', $names);
        }
        return array_values(array_filter(array_map(fn($name) => trim((string)$name), (array)$names), fn($name) => $name !== ''));
    }

/**
 * Report a 2.x parameter once per template.
 *
 * @param \Smarty_Internal_Template|null $smarty Template
 * @param string $old What was used
 * @param string $new What to use
 * @return void
 */
    protected function _deprecated($smarty, string $old, string $new) {
        $template = '';
        if (is_object($smarty) && method_exists($smarty, 'getSource')) {
            $source = $smarty->getSource();
            $template = (string)($source->filepath ?? $source->name ?? '');
        }
        $key = $template . '|' . $old;
        if (isset(static::$_deprecated[$key])) {
            return;
        }
        static::$_deprecated[$key] = true;
        trigger_error(sprintf('{Form->… %s} is deprecated in NataPHP 3.0: use %s%s.', $old, $new, $template !== '' ? ' (' . $template . ')' : ''), E_USER_DEPRECATED);
    }

}
