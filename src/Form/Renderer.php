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

namespace Nata\Form;

use FormException;
use Nata\Core\Configure;
use Nata\Form\Element\Checkbox;
use Nata\Form\Element\Input as InputElement;
use Nata\Form\Element\Radio;
use Nata\Form\Element\Select as SelectElement;
use Nata\Form\Element\Textarea as TextareaElement;
use Nata\Form\Widget\Template;
use Nata\Form\Widget\Widget;
use Nata\View\View;
use Nata\View\ViewBuilder;

/**
 * Renders elements: the field (label, control, description, error) through the
 * theme's field template, the control through a widget.
 *
 * Rendering never changes the element: the render options apply to that
 * render only.
 *
 * The theme and layout of the form being rendered are a context
 * (push()/pop()), so the templates of groups and fieldsets that call
 * `$row->elements()->render()` render with the form's theme.
 */
class Renderer {

/**
 * Widgets of the core, by name.
 *
 * @var array<string, string>
 */
    protected static $_widgets = [
        'input' => \Nata\Form\Widget\Input::class,
        'color' => \Nata\Form\Widget\Color::class,
        'range' => \Nata\Form\Widget\Range::class,
        'search' => \Nata\Form\Widget\Search::class,
        'phone' => \Nata\Form\Widget\Phone::class,
        'password' => \Nata\Form\Widget\Password::class,
        'textarea' => \Nata\Form\Widget\Textarea::class,
        'editor' => \Nata\Form\Widget\Textarea::class,
        'select' => \Nata\Form\Widget\Select::class,
        'checkbox' => \Nata\Form\Widget\Checkboxes::class,
        'checkboxes' => \Nata\Form\Widget\Checkboxes::class,
        'radio' => \Nata\Form\Widget\Radios::class,
        'radios' => \Nata\Form\Widget\Radios::class,
        'toggle' => \Nata\Form\Widget\Toggle::class,
        'segmented' => \Nata\Form\Widget\Segmented::class,
        'hidden' => \Nata\Form\Widget\Hidden::class,
        'static_text' => \Nata\Form\Widget\StaticText::class,
        'static' => \Nata\Form\Widget\StaticText::class,
        'upload' => \Nata\Form\Widget\Upload::class,
        'rating' => \Nata\Form\Widget\Rating::class,
    ];

/**
 * Element types that are a text input (widget 'input').
 *
 * @var array<int, string>
 */
    protected static $_inputTypes = [
        'text', 'email', 'number', 'decimal', 'fiscal_id', 'postal', 'url', 'month', 'week',
        'time', 'date', 'datetime', 'datetimelocal', 'name', 'autocomplete', 'input',
    ];

/**
 * Render options and their defaults.
 *
 * @var array
 */
    protected static $_defaults = [
        'class' => null,
        'replace_class' => false,
        'attrs' => [],
        'label' => null,
        'description' => null,
        'placeholder' => null,
        'layout' => null,
        'field_class' => null,
        'widget' => null,
        'widget_options' => [],
        'show_required' => null,
        'theme' => null,
    ];

/**
 * Contexts being rendered (theme, layout).
 *
 * @var array<int, array>
 */
    protected static $_stack = [];

/**
 * Widget instances.
 *
 * @var array<string, Widget>
 */
    protected static $_instances = [];

/**
 * Field of the control being rendered.
 *
 * @var array|null
 */
    protected static $_field;

/**
 * View that renders the theme's templates.
 *
 * @var \Nata\View\View|null
 */
    protected static $_view;

/**
 * Start rendering with a theme and layout (a form, a fieldset).
 *
 * @param string|Theme|null $theme Theme; null: the current one
 * @param string|null $layout Layout; null: the current one
 * @param array $options Render options of every field inside (a group's
 *     `class`…), over the current ones; a field's own options win
 * @return void
 */
    public static function push($theme = null, ?string $layout = null, array $options = []): void {
        $current = static::current();
        unset($options['theme'], $options['layout']);
        static::$_stack[] = [
            'theme' => $theme instanceof Theme ? $theme : ($theme ? Theme::get($theme) : $current['theme']),
            'layout' => $layout ?? $current['layout'],
            'options' => array_filter($options, fn($value) => $value !== null) + $current['options'],
        ];
    }

/**
 * End the context started by push().
 *
 * @return void
 */
    public static function pop(): void {
        array_pop(static::$_stack);
    }

/**
 * Current context.
 *
 * @return array ['theme' => Theme, 'layout' => ?string, 'options' => array]
 */
    public static function current(): array {
        if (static::$_stack) {
            return end(static::$_stack);
        }
        return ['theme' => Theme::get(), 'layout' => null, 'options' => []];
    }

/**
 * Theme being rendered.
 *
 * @return \Nata\Form\Theme
 */
    public static function theme(): Theme {
        return static::current()['theme'];
    }

/**
 * Forget contexts, widgets and the view (tests).
 *
 * @return void
 */
    public static function reset(): void {
        static::$_stack = [];
        static::$_instances = [];
        static::$_view = null;
        Theme::reset();
    }

/**
 * Normalize render options.
 *
 * @param array $options Options
 * @return array
 */
    public static function options(array $options): array {
        $options = array_filter($options, fn($value) => $value !== null) + static::current()['options'];
        // camelCase spellings from PHP
        foreach (['replaceClass' => 'replace_class', 'fieldClass' => 'field_class', 'widgetOptions' => 'widget_options', 'showRequired' => 'show_required'] as $camel => $snake) {
            if (array_key_exists($camel, $options) && !array_key_exists($snake, $options)) {
                $options[$snake] = $options[$camel];
            }
        }
        $options += static::$_defaults;
        $options['attrs'] = (array)$options['attrs'];
        $options['widget_options'] = (array)$options['widget_options'];
        return $options;
    }

/**
 * Render the whole field.
 *
 * @param \Nata\Form\Element $element Element
 * @param array $options Render options
 * @return string HTML
 */
    public static function field(Element $element, array $options = []): string {
        if (!$element->renderable()) {
            return '';
        }

        $options = static::options($options);
        $theme = static::_theme($options);
        $element->prepareRender($theme);
        $widgetName = static::widgetName($element, $options);
        $widget = static::widget($widgetName, $theme);

        $layout = $options['layout'] ?? $element->layout() ?? static::current()['layout'] ?? 'field';

        // A hidden field, or layout false (as in 2.x), is only its control
        if ($widget instanceof \Nata\Form\Widget\Hidden || $layout === false) {
            $html = static::_control($element, $options, $theme, $widget, null);
            $element->finishRender();
            return $html;
        }

        $field = static::_fieldData($element, $options, $theme, $widget, $widgetName);
        $field['control'] = static::_control($element, $options, $theme, $widget, $field);

        if ($layout === 'default') {
            $layout = 'field';
        }
        $template = $theme->template($layout);
        if ($template === null) {
            throw new FormException(sprintf('The form theme "%s" has no template "%s.tpl" (Form/%s/%s.tpl).', $theme->name(), $layout, $theme->name(), $layout));
        }

        $html = static::fetch($template, ['field' => $field, 'element' => $element]);
        $element->finishRender();

        return $html;
    }

/**
 * Render the control only.
 *
 * @param \Nata\Form\Element $element Element
 * @param array $options Render options
 * @return string HTML
 */
    public static function control(Element $element, array $options = []): string {
        if (!$element->renderable()) {
            return '';
        }

        $options = static::options($options);
        $theme = static::_theme($options);
        $element->prepareRender($theme);
        $widgetName = static::widgetName($element, $options);
        $widget = static::widget($widgetName, $theme);
        $field = $widget instanceof \Nata\Form\Widget\Hidden ? null : static::_fieldData($element, $options, $theme, $widget, $widgetName);
        $html = static::_control($element, $options, $theme, $widget, $field);
        $element->finishRender();

        return $html;
    }

/**
 * The `$field` of the field template, without the control.
 *
 * @param \Nata\Form\Element $element Element
 * @param array $options Render options
 * @return array
 */
    public static function fieldData(Element $element, array $options = []): array {
        $options = static::options($options);
        $theme = static::_theme($options);
        $element->prepareRender($theme);
        $widgetName = static::widgetName($element, $options);
        $field = static::_fieldData($element, $options, $theme, static::widget($widgetName, $theme), $widgetName);
        $element->finishRender();
        return $field;
    }

/**
 * Theme of a render.
 *
 * @param array $options Render options
 * @return \Nata\Form\Theme
 */
    protected static function _theme(array $options): Theme {
        return $options['theme'] ? Theme::get($options['theme']) : static::theme();
    }

/**
 * Name of the widget of an element: the render's, the element's, the one
 * named like the element type, or the one of its family.
 *
 * @param \Nata\Form\Element $element Element
 * @param array $options Render options
 * @return string
 */
    public static function widgetName(Element $element, array $options = []): string {
        $name = $options['widget'] ?? $element->widget();
        if ($name) {
            return $name;
        }

        $type = $element->widgetType();
        if (isset(static::$_widgets[$type]) || static::_registered($type) || static::theme()->template('widget/' . $type)) {
            return $type;
        }
        if (in_array($type, static::$_inputTypes, true)) {
            return 'input';
        }

        if ($element instanceof Checkbox) {
            return 'checkbox';
        }
        if ($element instanceof Radio) {
            return 'radio';
        }
        if ($element instanceof SelectElement) {
            return 'select';
        }
        if ($element instanceof TextareaElement) {
            return 'textarea';
        }
        if ($element instanceof InputElement) {
            return 'input';
        }

        return $type;
    }

/**
 * Widget class registered by the app (`Form.widgets.<name>`).
 *
 * @param string $name Widget name
 * @return string|null
 */
    protected static function _registered(string $name): ?string {
        $class = Configure::read('Form.widgets.' . $name);
        return is_string($class) && $class !== '' ? $class : null;
    }

/**
 * Widget instance: the theme's template `widget/<name>.tpl` first, then a
 * widget registered by the app, then the core's.
 *
 * @param string $name Widget name
 * @param \Nata\Form\Theme $theme Theme
 * @return \Nata\Form\Widget\Widget
 */
    public static function widget(string $name, Theme $theme): Widget {
        $template = $theme->template('widget/' . $name);
        $key = $template ? 'tpl:' . $template : $name;
        if (isset(static::$_instances[$key])) {
            return static::$_instances[$key];
        }

        if ($template) {
            $widget = new Template($name, $template);
        } else {
            $class = static::_registered($name) ?? static::$_widgets[$name] ?? null;
            if ($class === null) {
                throw new FormException(sprintf('Form widget "%s" not found: no %s widget and no template "widget/%s.tpl" in the theme "%s".', $name, $name, $name, $theme->name()));
            }
            $widget = new $class();
            if (!$widget instanceof Widget) {
                throw new FormException(sprintf('Form widget "%s" (%s) must extend %s.', $name, $class, Widget::class));
            }
        }

        return static::$_instances[$key] = $widget;
    }

/**
 * Info icon of the tooltip button.
 */
    public const TOOLTIP_ICON = '<svg class="nata-tooltip-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';

/**
 * A tooltip of the core, with no CSS framework: a button with the icon and
 * the bubble (`role="tooltip"`), shown on hover and focus, opened and closed
 * by a click or a tap, closed by Escape (nata.form.css, nata.form.js). The
 * theme's `tooltip.button` and `tooltip.bubble` classes are added. The button is not put
 * inside a `<label>` (no interactive content there): the templates put it
 * next to the label, in `.nata-field-head`, or inside a `<legend>`.
 *
 * @param string $id Id of the bubble (the control's `aria-describedby`)
 * @param string $text Text (escaped here)
 * @param \Nata\Form\Theme|null $theme Theme
 * @return string HTML
 */
    public static function tooltip(string $id, string $text, ?Theme $theme = null): string {
        $theme = $theme ?? Theme::get();
        $button = Widget::tag('button', [
            'type' => 'button',
            'class' => Widget::classes('nata-tooltip-button', $theme->class('tooltip.button')),
            'aria-label' => __('More information'),
            'aria-describedby' => $id,
        ], static::TOOLTIP_ICON);
        $bubble = Widget::tag('span', [
            'id' => $id,
            'role' => 'tooltip',
            'class' => Widget::classes('nata-tooltip-bubble', $theme->class('tooltip.bubble')),
        ], Widget::h($text));
        return Widget::tag('span', ['class' => 'nata-tooltip'], $button . $bubble);
    }

/**
 * Build the `$field` of the field template, without the control.
 *
 * @param \Nata\Form\Element $element Element
 * @param array $options Render options
 * @param \Nata\Form\Theme $theme Theme
 * @param \Nata\Form\Widget\Widget $widget Widget
 * @param string $widgetName Widget name
 * @return array
 */
    protected static function _fieldData(Element $element, array $options, Theme $theme, Widget $widget, string $widgetName): array {
        // attrs=['id' => …] of the render names the control, and so the label's for
        $id = isset($options['attrs']['id']) && is_scalar($options['attrs']['id']) && $options['attrs']['id'] !== ''
            ? (string)$options['attrs']['id']
            : (string)$element->attributes()->id();
        $error = $element->hasError() ? (string)$element->error() : '';
        $invalid = $error !== '';
        $allowHtml = (bool)$element->config('allowHtml');

        // The element's Label; the render's `label` (a text, false or
        // 'placeholder') only changes its text
        $labelObject = $element->label();
        $label = $options['label'] ?? null;
        $placeholder = false;
        if ($label === 'placeholder') {
            $label = null;
            $placeholder = true;
        }
        $label = $label ?? $labelObject->text();
        $label = $label === false || $label === null ? '' : (string)$label;
        $hidden = $labelObject->hidden() && !$placeholder;

        $description = $options['description'] ?? $element->description();
        $description = $description === false || $description === null ? '' : (string)$description;

        $tooltip = $labelObject->tooltip();
        if ($tooltip instanceof Tooltip) {
            $tooltip = $tooltip->content();
        }
        $tooltip = $tooltip === false || $tooltip === null ? '' : (string)$tooltip;

        // The cue: as the label says, else as the element is (required, or
        // showRequired of the element or of the render)
        if ($labelObject->required() !== null) {
            $required = $labelObject->required();
        } else {
            $showRequired = $options['show_required'] ?? $element->showRequired();
            $required = $element->isRequired() || (bool)$showRequired;
        }

        $labelable = $theme->labelable($widgetName) ?? $widget->labelable($element);
        $group = $widget->group($element);
        $fieldset = $group && $theme->groups() === 'fieldset';

        if ($fieldset) {
            $labelTag = 'legend';
            $labelAttrs = '';
        } elseif ($labelable && !$group) {
            $labelTag = 'label';
            $labelAttrs = 'for="' . Widget::h($id) . '"';
        } else {
            $labelTag = 'span';
            $labelAttrs = '';
        }
        $labelId = $labelObject->id() ?? $id . '-label';
        if ($labelTag === 'span' || $labelObject->id() !== null) {
            $labelAttrs = trim($labelAttrs . ' id="' . Widget::h($labelId) . '"');
        }

        // The cue of a field that is not required ("(optional)"): the
        // label's, else the theme's; not on a lone checkbox or switch, where
        // "no" is an answer. A checkbox of one option is lone even when it
        // posts a list (multiple, the default), drawn as a group
        $optional = '';
        $lone = in_array($widgetName, ['checkbox', 'checkboxes', 'toggle'], true)
            && (!$group || (method_exists($element, 'options') && $element->options()->count() === 1));
        if (!$required && $label !== '' && !$placeholder && !$lone) {
            $optional = $labelObject->optional() ?? $theme->optionalCue();
            $optional = $optional === true ? __('(optional)') : (is_string($optional) ? $optional : '');
        }

        // The label's text with its prefix and suffix
        $labelHtml = '';
        if ($label !== '' && !$placeholder) {
            $labelHtml = $allowHtml ? $label : Widget::h($label);
            if ($labelObject->prefix() !== '') {
                $labelHtml = Widget::tag('span', ['class' => 'nata-label-prefix'], $allowHtml ? $labelObject->prefix() : Widget::h($labelObject->prefix())) . ' ' . $labelHtml;
            }
            if ($labelObject->suffix() !== '') {
                $labelHtml .= ' ' . Widget::tag('span', ['class' => 'nata-label-suffix'], $allowHtml ? $labelObject->suffix() : Widget::h($labelObject->suffix()));
            }
        }

        $counterMax = static::_counterMax($element, $options, $theme, $widget);
        $automatic = ($options['description'] ?? null) === null;
        if ($automatic && !$theme->lengthHint()) {
            // The theme says no to the sentences of the length rules
            if (method_exists($element, 'hasLengthDescription') && $element->hasLengthDescription()) {
                $description = '';
            }
        } elseif ($automatic && $counterMax === null && $description === '' && $element->description() === null) {
            $description = static::_maxLengthSentence($element, $widget);
        }
        $counter = '';
        if ($counterMax !== null) {
            $value = $element->getValueOutput();
            $count = is_string($value) ? mb_strlen(str_replace("
", "
", $value)) : 0;
            $counter = Widget::tag('span', [
                'id' => $id . '-counter',
                'class' => Widget::classes($theme->class('counter'), $count >= $counterMax ? $theme->class('counter.limit') : ''),
                'data-nata-counter-for' => $id,
                'data-max' => $counterMax,
                'data-limit-class' => $theme->class('counter.limit'),
            ], $count . '/' . $counterMax);
        }

        // The tooltip's text describes the control too: read with the field
        $describedBy = trim(($description !== '' ? $id . '-description ' : '') . ($tooltip !== '' ? $id . '-tooltip ' : '') . ($counter !== '' ? $id . '-counter ' : '') . $id . '-error');

        return [
            'id' => $id,
            'name' => $element->name(),
            'widget' => $widgetName,
            'class' => Widget::classes('form-group', $id, $invalid ? 'nata-field--invalid' : '', $theme->class('field'), $options['field_class']),
            'label' => $labelHtml,
            'labelText' => $label,
            'labelTag' => $labelTag,
            'labelAttrs' => $labelAttrs,
            'labelId' => $labelId,
            'labelClass' => Widget::classes($theme->class('label'), $labelObject->class(), $hidden ? 'nata-sr-only' : '', $invalid ? $theme->class('invalidLabel') : ''),
            'labelHidden' => $hidden,
            'placeholder' => $placeholder,
            'required' => $required,
            'requiredCue' => Widget::h($labelObject->cue()),
            'requiredClass' => $theme->class('required'),
            'optionalCue' => Widget::h($optional),
            'optionalClass' => Widget::classes('nata-label-optional', $theme->class('optional')),
            'tooltip' => Widget::h($tooltip),
            'tooltipId' => $id . '-tooltip',
            'tooltipHtml' => $tooltip === '' ? '' : static::tooltip($id . '-tooltip', $tooltip, $theme),
            // A hidden label alone takes no room: no margin of the theme
            'headClass' => Widget::classes('nata-field-head', $hidden && $tooltip === '' ? '' : $theme->class('head')),
            'description' => $description === '' ? '' : ($allowHtml ? $description : Widget::h($description)),
            'descriptionId' => $id . '-description',
            'descriptionClass' => $theme->class('description'),
            'counter' => $counter,
            'counterId' => $id . '-counter',
            'counterMax' => $counterMax,
            'error' => Widget::h($error),
            'errorId' => $id . '-error',
            'errorClass' => Widget::classes('nata-field-error', $invalid ? 'nata-field-error--visible' : '', $theme->class('error')),
            'invalid' => $invalid,
            'group' => $group,
            'fieldset' => $fieldset,
            'groupAttrs' => $fieldset ? 'aria-describedby="' . Widget::h($describedBy) . '"' : '',
            'describedBy' => $describedBy,
            'labelable' => $labelable,
        ];
    }

/**
 * Build the control's attributes and call the widget.
 *
 * @param \Nata\Form\Element $element Element
 * @param array $options Render options
 * @param \Nata\Form\Theme $theme Theme
 * @param \Nata\Form\Widget\Widget $widget Widget
 * @param array|null $field Field data (null for a hidden field)
 * @return string HTML
 */
    protected static function _control(Element $element, array $options, Theme $theme, Widget $widget, ?array $field): string {
        $attrs = static::_elementAttrs($element);

        // Classes: the theme's, the element's, the render's
        $classKey = $widget->classKey($element);
        $themeClass = $classKey === '' ? '' : $theme->class($classKey);
        $elementClass = $attrs['class'] ?? '';
        $renderClass = $options['class'];
        if (isset($options['attrs']['class'])) {
            $renderClass = Widget::classes($renderClass, $options['attrs']['class']);
            unset($options['attrs']['class']);
        }
        $invalid = $field !== null && $field['invalid'];
        $attrs['class'] = $options['replace_class'] && $renderClass !== null
            ? Widget::classes($renderClass)
            : Widget::classes($themeClass, $elementClass, $renderClass, $invalid && $classKey !== '' ? $theme->class('invalid.' . $classKey) : '');

        if ($field !== null) {
            $attrs = static::_constraints($element, $attrs, $theme, $widget);

            if ($field['placeholder'] && $field['labelText'] !== '') {
                $attrs['placeholder'] = $field['labelText'] . ($field['required'] ? ' ' . $element->label()->cue() : '');
                $attrs['aria-label'] = $field['labelText'];
            }
            if ($options['placeholder'] !== null) {
                $attrs['placeholder'] = $options['placeholder'];
            }

            if (!$field['labelable'] && !$field['fieldset'] && $field['label'] !== '') {
                $attrs['aria-labelledby'] = $field['labelId'];
            }
            if (!$field['fieldset']) {
                $attrs['aria-describedby'] = $field['describedBy'];
            }
            if ($invalid) {
                $attrs['aria-invalid'] = 'true';
            }
        }

        // Live validation of this field (on or off; null: the form's choice)
        $live = $element->liveValidate();
        if ($live !== null) {
            $attrs['data-live-validate'] = $live ? 'true' : 'false';
        }

        // The render's attributes win; false/null removes (not data-*)
        foreach ($options['attrs'] as $name => $value) {
            $attrs[$name] = $value;
        }

        $widgetOptions = $options['widget_options'] + (array)$element->widgetOptions();

        $previous = static::$_field;
        static::$_field = $field;
        try {
            return $widget->render($element, $attrs, $widgetOptions, $theme);
        } finally {
            static::$_field = $previous;
        }
    }

/**
 * `$field` of the control being rendered (for widgets written in Smarty).
 *
 * @return array|null
 */
    public static function currentField(): ?array {
        return static::$_field;
    }

/**
 * The element's attributes as a flat array (data-* expanded).
 *
 * @param \Nata\Form\Element $element Element
 * @return array
 */
    protected static function _elementAttrs(Element $element): array {
        $attrs = [];
        foreach ($element->attributes()->toArray() as $name => $value) {
            if ($name === 'data') {
                foreach ((array)$value as $key => $data) {
                    $attrs['data-' . $key] = $data;
                }
                continue;
            }
            if ($name === 'class') {
                $value = Widget::classes($value);
            }
            $attrs[$name] = $value;
        }
        return $attrs;
    }

/**
 * Maximum of the character counter: a text field with only a maximum length
 * (a minimum or exact length gets its sentence instead), when the theme has
 * the counter and keeps `maxlength`. `attrs=['maxlength' => …]` of the render
 * wins (false: no counter).
 *
 * @param \Nata\Form\Element $element Element
 * @param array $options Render options
 * @param \Nata\Form\Theme $theme Theme
 * @param \Nata\Form\Widget\Widget $widget Widget
 * @return int|null
 */
    protected static function _counterMax(Element $element, array $options, Theme $theme, Widget $widget): ?int {
        if (!$theme->counter() || !$theme->constraint('maxlength') || !$widget->textConstraints($element)) {
            return null;
        }
        // A number is typed in a text input, but it is not text
        if ($element instanceof \Nata\Form\Element\Number) {
            return null;
        }
        // One input per language: no single count
        if (method_exists($element, 'translate') && $element->translate()) {
            return null;
        }
        if (array_key_exists('maxlength', $options['attrs'])) {
            $max = $options['attrs']['maxlength'];
            return is_numeric($max) && (int)$max > 0 ? (int)$max : null;
        }
        $between = $element->between();
        $hasMin = $element->length() || $element->minLength() || (is_array($between) && count($between) === 2);
        $max = $element->maxLength();
        return !$hasMin && $max ? (int)$max : null;
    }

/**
 * The sentence of a field with only a maximum length, when it has no
 * counter (the theme turned it off, a translated field…).
 *
 * @param \Nata\Form\Element $element Element
 * @param \Nata\Form\Widget\Widget $widget Widget
 * @return string
 */
    protected static function _maxLengthSentence(Element $element, Widget $widget): string {
        if (!$widget->textConstraints($element) || $element instanceof \Nata\Form\Element\Number) {
            return '';
        }
        $between = $element->between();
        if ($element->length() || $element->minLength() || (is_array($between) && count($between) === 2)) {
            return '';
        }
        $max = $element->maxLength();
        return $max ? __('Maximum length of %d characters', (int)$max) : '';
    }

/**
 * Constraint attributes from the element's rules (what the element did not
 * set already; what the theme leaves out is removed).
 *
 * @param \Nata\Form\Element $element Element
 * @param array $attrs Attributes
 * @param \Nata\Form\Theme $theme Theme
 * @param \Nata\Form\Widget\Widget $widget Widget
 * @return array
 */
    protected static function _constraints(Element $element, array $attrs, Theme $theme, Widget $widget): array {
        if ($element->isRequired() && !$element->disabled() && !$element->readOnly()) {
            $attrs['required'] = $attrs['required'] ?? true;
        } elseif (($attrs['required'] ?? null) === true) {
            // required by a callback that says no now
            unset($attrs['required']);
        }

        if ($widget->textConstraints($element)) {
            $length = $element->length();
            $min = $element->minLength();
            $max = $element->maxLength();
            $between = $element->between();
            if ($length) {
                $min = $max = $length;
            } elseif (is_array($between) && count($between) === 2) {
                [$min, $max] = array_values($between);
            }
            if ($min && !isset($attrs['minlength'])) {
                $attrs['minlength'] = (int)$min;
            }
            if ($max && !isset($attrs['maxlength'])) {
                $attrs['maxlength'] = (int)$max;
            }
            if (!isset($attrs['pattern'])) {
                $pattern = static::pattern($element->match());
                if ($pattern !== null) {
                    $attrs['pattern'] = $pattern;
                }
            }
        }

        foreach (['required', 'minlength', 'maxlength', 'min', 'max', 'step', 'pattern'] as $name) {
            if (!$theme->constraint($name)) {
                unset($attrs[$name]);
            }
        }

        return $attrs;
    }

/**
 * HTML `pattern` from a PHP regular expression, when the browser reads it the
 * same: delimited by '/', anchored with ^…$, no flag but 'u', no syntax only
 * PHP has. Null otherwise (only the server checks it).
 *
 * @param mixed $match The element's match rule
 * @return string|null
 */
    public static function pattern($match): ?string {
        if (!is_string($match) || !preg_match('#^/\^(.*)\$/(u?)$#s', $match, $parts)) {
            return null;
        }
        $body = $parts[1];
        if ($body === '' || preg_match('/\(\?P?<(?![=!])|\(\?>|\(\?[a-zA-Z-]+[:)]|\\\\[AzZGQEK]|[*+?}]\+|\(\?\(|\\\\[pP]\{/', $body)) {
            return null;
        }
        if (@preg_match('/' . $body . '/u', '') === false) {
            return null;
        }
        return $body;
    }

/**
 * Path of a template of the theme being rendered.
 *
 * @param string $name Template name
 * @return string
 * @throws \FormException When the theme has no such template
 */
    public static function template(string $name): string {
        $theme = static::theme();
        $file = $theme->template($name);
        if ($file === null) {
            throw new \FormException(sprintf('The form theme "%s" has no template "%s.tpl".', $theme->name(), $name));
        }
        return $file;
    }

/**
 * Render a theme template with variables.
 *
 * @param string $file Absolute path of the template
 * @param array $vars Variables
 * @return string HTML
 */
    public static function fetch(string $file, array $vars): string {
        return static::view()->fetchFile($file, $vars);
    }

/**
 * View of the theme templates (one for all the fields: one Smarty).
 *
 * @return \Nata\View\View
 */
    public static function view(): View {
        if (static::$_view === null) {
            static::$_view = ViewBuilder::build();
        }
        return static::$_view;
    }

}
