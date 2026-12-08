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

use Nata\Core\NataObject;
use Nata\Utility\Validation;
use Nata\Utility\Inflector;
use Nata\Event\Listener;
use Nata\Event\Manager;
use Nata\Event\Event;
use Nata\I18n\I18n;
use FormException;
use Closure;
use Nata\Utility\Hash;
use Nata\Utility\Sanitize;

/**
 * Element object.
 */
class Element extends NataObject implements Listener {

/**
 * Form instance.
 *
 * @var Form
 */
    protected $_form;

/**
 * Element class name.
 *
 * @var string
 */
    protected $_className;

/**
 * Allow element to be rendered.
 *
 * @var bool
 */
    protected $_render;

/**
 * Element name.
 *
 * @var string
 */
    protected $_name;

/**
 * Element class alias.
 *
 * @var string
 */
    protected $_element;

/**
 * Element id.
 *
 * @var array
 */
    protected $_id;

/**
 * Element data.
 *
 * @var \Nata\Form\Data
 */
    protected $_data;

/**
 * Translatable data.
 *
 * @var bool
 */
    protected $_translate;

/**
 * List of languages.
 *
 * @var array
 */
    protected $_languages;

/**
 * Element label (made when first asked for).
 *
 * @var \Nata\Form\Label|null
 */
    protected $_label;

/**
 * Element description.
 *
 * @var string
 */
    protected $_description;


/**
 * Widget of the control (null: from the element type).
 *
 * @var string|null
 */
    protected $_widget;

/**
 * Type the widget is chosen by (null: the element type, underscored).
 *
 * @var string|null
 */
    protected $_widgetType;

/**
 * Widget options: values for the widget that are not HTML attributes.
 *
 * @var array
 */
    protected $_widgetOptions = [];

/**
 * Show the required cue without the required rule.
 *
 * @var bool|callable|null
 */
    protected $_showRequired;

/**
 * Check with the server as it changes: true, false (not even when the form
 * has liveValidate), null (the form's choice).
 *
 * @var bool|null
 */
    protected $_liveValidate;

/**
 * Field template of the theme by default ('field', 'horizontal'…; null: the form's).
 *
 * @var string|null
 */
    protected $_layout;

/**
 * Element value.
 *
 * @var mixed
 */
    protected $_value;

/**
 * Type cast value to given var type.
 *
 * @var string
 */
    protected $_valueType;

/**
 * Element default value.
 *
 * @var mixed
 */
    protected $_defaultValue;

/**
 * Element list of HTML attributes.
 *
 * @var array
 */
    protected $_attributes;

/**
 * Is required.
 *
 * @var bool
 */
    protected $_required = false;

/**
 * Form submitted.
 *
 * @var bool
 */
    protected $_submitted = false;

/**
 * Is empty custom callback.
 *
 * @var callback
 */
    protected $_empty;

/**
 * Is disabled.
 *
 * @var bool
 */
    protected $_disabled = false;

/**
 * Exact length required.
 *
 * @var int
 */
    protected $_length;

/**
 * Maximum string length.
 *
 * @var int
 */
    protected $_maxLength;

/**
 * Accept only the values of the options (Select, Radio, Checkbox). False for
 * options that change in the browser (e.g. filled by JavaScript).
 *
 * @var bool
 */
    protected $_onlyOptions = true;

/**
 * Minimum string length.
 *
 * @var int
 */
    protected $_minLength;

/**
 * Between range of values.
 *
 * ### Example
 * $element->between([3, 10]);
 *
 * @var array
 */
    protected $_between;

/**
 * Match string or regex.
 *
 * ### Example
 * $element->match('this string');
 * $element->match('/[0-9]/');
 *
 * @var string
 */
    protected $_match;

/**
 * Custom validation.
 *
 * @var callable
 */
    protected $_validation;

/**
 * Parse: the submitted value (UI) to the model's, before the validation,
 * after the element type's own (_parseValue()).
 * Signature: function ($value, $element): mixed
 *
 * @var callable|null
 */
    protected $_parse;

/**
 * Format: the model's value to the UI's, before rendering, after the
 * element type's own (_formatValue()).
 * Signature: function ($value, $element): mixed
 *
 * @var callable|null
 */
    protected $_format;

/**
 * The value as submitted, before parse (shown again next to its error).
 *
 * @var mixed
 */
    protected $_submittedValue;

/**
 * Theme of the render being prepared.
 *
 * @var \Nata\Form\Theme|null
 */
    protected $_renderTheme;

/**
 * Whether the submitted value went through parse.
 *
 * @var bool
 */
    protected $_parsed = false;

/**
 * Multiple value options.
 *
 * @var array|OptionRegistry
 */
    protected $_options;

/**
 * Error message.
 *
 * @var string
 */
    protected $_error;

/**
 * Group row that element is part of.
 *
 * @var \Nata\Form\GroupRow
 */
    protected $_groupRow;

/**
 * Element validation state.
 *
 * @var bool
 */
    protected $_isValid;

/**
 * Read only.
 *
 * @var bool
 */
    protected $_readOnly = false;

/**
 * Flatten data.
 *
 * @var bool
 */
    protected $_flattenData = false;

/**
 * Data manager.
 *
 * @var DataManager
 */
    protected $_dataManager;

/**
 * Show when.
 *
 * @var array
 */
    protected $_showWhen;

/**
 * Hide when.
 *
 * @var array
 */
    protected $_hideWhen;

/**
 * Construtor.
 *
 * @param \Nata\Form\Form $form Form instance
 * @param array $config Element configuration
 * @param \Nata\Form\GroupRow|Fieldset|null $groupRow Parent instance
 */
    public function __construct(Form $form, array $config, GroupRow|Fieldset|null $groupRow = null) {
        static::assertNoRemovedOptions($config, 'element "' . ($config['name'] ?? '?') . '"');

        $config += [
            'className' => null,
            'id' => null,
            'name' => null,
            'type' => null,
            'element' => null,
            'value' => null,
            'valueType' => null,
            'label' => null,
            'row' => null,
            'description' => null,
            'tooltip' => null,
            'widget' => null,
            'widgetOptions' => null,
            'showRequired' => null,
            'liveValidate' => null,
            'required' => null,
            'empty' => null,
            'translate' => null,
            'languages' => null,
            'disabled' => null,
            'flattenData' => null,
            'readOnly' => null,
            'length' => null,
            'minLength' => null,
            'maxLength' => null,
            'onlyOptions' => null,
            'between' => null,
            'match' => null,
            'validation' => null,
            'attrs' => array(),
            'options' => null,
            'data' => null,
            'eventManager' => null,
            'dataManager' => null,
            'layout' => null,
            'requiredLabelCue' => null,
            'allowHtml' => false,
            'render' => true,
            'showWhen' => null,
            'hideWhen' => null,
            '_groupRow' => null,
            'parse' => null,
            'format' => null
        ];

        $this->_form = $form;
        // Ignore if iit's not group row instance
        $this->_groupRow = $groupRow instanceof GroupRow ? $groupRow : null;
        $this->_id = (array)$config['id'];
        $this->name($config['name']);
        $this->_data = $config['data'];
        $this->_element = $config['element'];
        $this->_className = $config['className'];
        $this->_required = $config['required'];
        $this->_empty = $config['empty'];
        $this->_translate = $config['translate'];
        $this->_languages = $config['languages'];
        $this->_defaultValue = $config['value'];
        $this->_dataManager = $config['dataManager'];
        $this->_flattenData = $config['flattenData'];
        $this->_render = $config['render'];
        $this->_showWhen = $config['showWhen'];
        $this->_hideWhen = $config['hideWhen'];

        if ($config['eventManager']) {
            $this->_eventManager = $config['eventManager'];
            $this->_eventManager->on($this);
        }

        if ($config['label'] !== null) {
            $this->label($config['label']);
        }
        if ($config['description'] !== null) {
            $this->_description = $config['description'];
        }
        if ($config['tooltip']) {
            $this->tooltip($config['tooltip']);
        }
        if ($config['widget']) {
            $this->_widget = $config['widget'];
        }
        if ($config['widgetOptions']) {
            $this->_widgetOptions = (array)$config['widgetOptions'];
        }
        if ($config['liveValidate'] !== null) {
            $this->_liveValidate = (bool)$config['liveValidate'];
        }
        if ($config['showRequired'] !== null) {
            $this->_showRequired = $config['showRequired'];
        }
        if ($config['layout'] !== null) {
            $this->_layout = $config['layout'];
        }
        if ($config['disabled'] !== null) {
            $this->disabled($config['disabled']);
        }
        if ($config['readOnly'] !== null) {
            $this->readOnly($config['readOnly']);
        }
        if ($config['length']) {
            $this->length($config['length']);
        }
        if ($config['maxLength']) {
            $this->maxLength($config['maxLength']);
        }
        if ($config['onlyOptions'] !== null) {
            $this->onlyOptions((bool)$config['onlyOptions']);
        }
        if ($config['minLength']) {
            $this->minLength($config['minLength']);
        }
        if ($config['between']) {
            $this->between($config['between']);
        }
        if ($config['match']) {
            $this->match($config['match']);
        }
        if ($config['validation']) {
            $this->_validation = $config['validation'];
        }
        if ($config['parse'] !== null) {
            $this->parse($config['parse']);
        }
        if ($config['format'] !== null) {
            $this->format($config['format']);
        }
        if ($config['attrs']) {
            $this->attributes()->set($config['attrs']);
        }
        if ($config['options']) {
            $this->_options = $config['options'];
        }
        if ($config['requiredLabelCue'] !== null) {
            $this->label()->cue($config['requiredLabelCue']);
        }

        $this->valueType($config['valueType']);

        $this->initialize($config);

        $this->startup();

        // A 2.x element of an app: its validation would no longer run
        if (method_exists($this, '_valid')) {
            throw new FormException(sprintf('%s::_valid($data): bool was replaced in NataPHP 3.0 by _validate($value): ?string (the error, or null when valid); a value conversion goes in _parseValue() and _formatValue().', static::class));
        }
    }

/**
 * Pseudo-constructor.
 * This method is called after user and defaults are setup in class.
 *
 * @param array $config Element configuration
 * @return void
 */
    public function initialize($config) {
        $this->config($config);
    }

/**
 * Startup is called after all element data is set.
 *
 * @return void
 */
    public function startup() {}

/**
 * Validation of the element type, after the required and array checks and
 * before the length and match rules: the error, or null when valid. It
 * checks the value (parsed); it changes nothing (that is _parseValue()).
 *
 * @param mixed $value Value (parsed, not empty)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        return null;
    }

/**
 * Whether the element takes an array as value (multiple values, files,
 * translations). Fields of one value (text, email...) say no, and an array
 * posted to them is an error.
 *
 * @return bool
 */
    protected function _acceptsArray(): bool {
        return true;
    }

/**
 * Check that every submitted value is one of the element's options (Select,
 * Radio, Checkbox): a value the form does not offer is an error, not data.
 *
 * Elements whose options are loaded only when rendering (Gender, Yesno) have
 * none at validation time, and are not checked; nor is one with
 * onlyOptions false.
 *
 * @param mixed $data Submitted value(s)
 * @return string|null The error, or null when valid
 */
    protected function _validOptions($data): ?string {
        $options = $this->options();
        if (!$this->_onlyOptions || $options->count() === 0) {
            return null;
        }

        foreach ((array)$data as $value) {
            if (is_scalar($value) && (string)$value === '') {
                continue;
            }
            if (!is_scalar($value) || !$options->has(is_bool($value) ? (int)$value : $value)) {
                return __('Choose one of the options.');
            }
        }

        return null;
    }

/**
 * Returns the \Nata\Event\Manager manager instance that is handling any callbacks.
 * You can use this instance to register any new listeners or callbacks to the
 * controller events, or create your own events and trigger them at will.
 *
 * @param \Nata\Event\Manager $eventManager Event manager instance
 * @return \Nata\Event\Manager
 */
    public function eventManager($eventManager = null) {
        if ($eventManager === null) {
            if ($this->_eventManager === null) {
                $this->_eventManager = new Manager();
                $this->_eventManager->on($this);
            }
            return $this->_eventManager;
        }
        $this->_eventManager = $eventManager;
        return $this;
    }

/**
 * Returns a list of all events that will fire in the model during it's lifecycle.
 * You can override this function to add you own listener callbacks
 *
 * @return array
 */
    public function implementedEvents() {
        return array(
            'Form.beforeValidation' => 'beforeValidation',
            'Form.afterValidation' => 'afterValidation',
            $this->name() . '.beforeRender' => 'beforeRender',
            $this->name() . '.afterRender' => 'afterRender'
        );
    }

/**
 * Get element's id.
 *
 * @return array
 */
    public function id() {
        $name = explode('.', $this->name());
        return array_merge($this->_id, $name);
    }

/**
 * Get/set element's name.
 *
 * @param string $name Element name
 * @return $this|string
 */
    public function name($name = null) {
        if ($name === null) {
            if ($this->_name === null) {
                $this->_name = md5($this->_className . microtime());
            }
            return $this->_name;
        }
        $this->_name = $name;
        return $this;
    }

/**
 * Get/set render-only element.
 *
 * @param bool $readOnly Just render element
 * @return $this|bool
 */
    public function readOnly($readOnly = null) {
        return $this->_property('_readOnly', $readOnly);
    }

/**
 * Get/set disabled element.
 *
 * @param bool $disabled Disable element
 * @return $this|bool
 */
    public function disabled($disabled = null) {
        return $this->_property('_disabled', $disabled);
    }

/**
 * Get/set form instance.
 *
 * @param \Nata\Form\Form $form Form instance
 * @return $this|\Nata\Form\Form
 */
    public function form(?Form $form = null) {
        if ($form === null) {
            return $this->_form;
        }
        $this->_form = $form;
        return $this;
    }

/**
 * Get element's type.
 *
 * @return string
 */
    public function element() {
        return $this->_element;
    }

/**
 * Get/set element's label. Read, it is always a Label (its text with
 * `(string)`); set, a text, a Closure (element, group row) that gives the
 * text, false (no label), an array of Label options, or a Label.
 *
 * ```php
 * $element->label()->text(__('Name'))->suffix(__('(as on your ID)'));
 * ```
 *
 * @param string|\Closure|array|\Nata\Form\Label|false|null $label Label
 * @return $this|\Nata\Form\Label
 */
    public function label($label = null) {
        if ($label === null) {
            if ($this->_label === null) {
                $this->_label = new Label([], $this);
            }
            return $this->_label;
        }

        if ($label instanceof Label) {
            $this->_label = $label->element($this);
        } elseif (is_array($label)) {
            $this->label()->set($label);
        } else {
            $this->label()->text($label);
        }
        return $this;
    }

/**
 * Group row the element is in, if any.
 *
 * @return \Nata\Form\GroupRow|null
 */
    public function groupRow(): ?GroupRow {
        return $this->_groupRow;
    }

/**
 * Get/set if translatable element.
 *
 * @param bool $translate Translatable
 * @return $this|bool
 */
    public function translate($translate = null) {
        if ($translate !== null) {
            $this->data()->translate($translate);
        }
        return $this->_property('_translate', $translate);
    }

/**
 * Get/set element's description.
 *
 * @param string $description Element description
 * @return $this|string
 */
    public function description($description = null) {
        return $this->_property('_description', $description);
    }

/**
 * Get/set the tooltip of the label (`label()->tooltip()`): a text, a Closure
 * (tooltip, element, group row) that fills it, or a Tooltip.
 *
 * @param string|\Closure|\Nata\Form\Tooltip|false|null $tooltip Tooltip
 * @return $this|\Nata\Form\Tooltip|null
 */
    public function tooltip($tooltip = null) {
        if ($tooltip === null) {
            return $this->label()->tooltip();
        }
        $this->label()->tooltip($tooltip);
        return $this;
    }

/**
 * Get/set the widget of the control ('toggle', 'select', a theme's
 * `widget/<name>.tpl`…). Null: chosen from the element type.
 *
 * @param string|null $widget Widget name
 * @return $this|string|null
 */
    public function widget($widget = null) {
        return $this->_property('_widget', $widget);
    }

/**
 * Get/set the type the widget is chosen by (the element type, underscored:
 * 'fiscal_id', 'datetimelocal'…).
 *
 * @param string|null $type Type
 * @return $this|string
 */
    public function widgetType($type = null) {
        if ($type === null) {
            return $this->_widgetType ?? Inflector::underscore((string)$this->_element);
        }
        $this->_widgetType = $type;
        return $this;
    }

/**
 * Get/set widget options: values for the widget that are not HTML attributes
 * (a button text, an icon, the current file). They never reach the markup.
 *
 * @param array|null $options Widget options
 * @return $this|array
 */
    public function widgetOptions(?array $options = null) {
        if ($options === null) {
            return $this->_widgetOptions;
        }
        $this->_widgetOptions = $options;
        return $this;
    }

/**
 * Get/set whether the required cue is shown without the required rule
 * (e.g. a file needed only on a new record). A callable gets the element.
 *
 * @param bool|callable|null $showRequired Show the cue
 * @return $this|bool
 */
    public function showRequired($showRequired = null) {
        if ($showRequired === null) {
            $show = $this->_showRequired;
            if ($show instanceof Closure || (is_callable($show) && !is_string($show))) {
                return (bool)$show($this, $this->_groupRow);
            }
            return (bool)$show;
        }
        $this->_showRequired = $showRequired;
        return $this;
    }

/**
 * Get/set live validation of this field: true, false (not even when the
 * form has liveValidate), null (the form's choice).
 *
 * @param bool|null $liveValidate Live validation
 * @return $this|bool|null
 */
    public function liveValidate($liveValidate = null) {
        if (func_num_args() === 0) {
            return $this->_liveValidate;
        }
        $this->_liveValidate = $liveValidate === null ? null : (bool)$liveValidate;
        return $this;
    }

/**
 * Get/set the field template of the theme used by default ('field',
 * 'horizontal', any `<layout>.tpl` of the theme).
 *
 * @param string|null $layout Layout
 * @return $this|string|null
 */
    public function layout($layout = null) {
        if ($layout === null) {
            return $this->_layout;
        }

        $this->_layout = $layout;

        return $this;
    }

/**
 * Throw on options removed in 3.0, naming their replacement.
 *
 * @param array $config Configuration of a form or element
 * @param string $what What is configured (for the message)
 * @return void
 * @throws \FormException
 */
    public static function assertNoRemovedOptions(array $config, string $what): void {
        $removed = [
            'theme' => "set Configure 'Form.theme', or {Form->open theme=…}",
            'template' => "use 'widget' (the control) or 'layout' (the whole field)",
            'columnSize' => 'the label width is the theme\'s horizontal.tpl',
            'labelAsPlaceholder' => "use the render option label='placeholder'",
        ];
        foreach ($removed as $option => $replacement) {
            if (isset($config[$option]) && $config[$option] !== null && $config[$option] !== false) {
                throw new FormException(sprintf('The option "%s" of %s was removed in NataPHP 3.0: %s.', $option, $what, $replacement));
            }
        }
    }

/**
 * Get/set element's error.
 *
 * @param string $error Element value
 * @return $this|string
 */
    public function error($error = null) {
        // An element with an error is not valid, also when the error comes
        // after the validation (the form's JSON said it was)
        if ($error !== null && $error !== false && $error !== '') {
            $this->_isValid = false;
        }
        return $this->_property('_error', $error);
    }

/**
 * Get/set element requirement.
 *
 * @param bool|callable|string $required Required
 * @return $this|bool
 */
    public function required($required = null) {
        if ($required === null) {
            $required = $this->_required;

            if ($required !== null && $required instanceof Closure) {
                $required = $required($this, $this->_groupRow);
            }

            if ($required === true) {
                $required = __('This field is required!');
            }

            return $this->_required = $required;
        }

        $this->_required = $required;

        return $this;
    }

/**
 * Get/set length requirement.
 *
 * @param int $length Length
 * @return $this|int
 */
    public function length($length = null) {
        return $this->_property('_length', $length);
    }

/**
 * Get/set minimum length requirement.
 *
 * @param int $minLength Minimum length
 * @return $this|int
 */
    public function minLength($minLength = null) {
        return $this->_property('_minLength', $minLength);
    }

/**
 * Get/set maximum length requirement.
 *
 * @param int $maxLength Maximum length
 * @return $this|int
 */
    public function maxLength($maxLength = null) {
        return $this->_property('_maxLength', $maxLength);
    }

/**
 * Get/set whether only the values of the options are accepted.
 *
 * @param bool $onlyOptions Only the options' values
 * @return $this|bool
 */
    public function onlyOptions($onlyOptions = null) {
        return $this->_property('_onlyOptions', $onlyOptions);
    }

/**
 * Get/set minimum and maximum number.
 *
 * @param array $between Number
 * @return $this|int
 */
    public function between($between = null) {
        return $this->_property('_between', $between);
    }

/**
 * Get/set match string/regex.
 * Can be an regular expression or string.
 *
 * @param string $match String/regex to compare
 * @return $this|string
 */
    public function match($match = null) {
        return $this->_property('_match', $match);
    }

/**
 * Get/set valid validation.
 *
 * @param callable $validation Callable
 * @return $this|callable
 */
    public function validation(?callable $validation = null) {
        if ($validation === null) {
            return $this->_validation;
        }
        return $this->_property('_validation', $validation);
    }

/**
 * Get/set the parse callback: the submitted value (UI) to the model's.
 * It runs before the validation, which checks what it returns, and after
 * the element type's own; not on an empty value. A value it cannot parse
 * is returned as is, for the validation to refuse.
 *
 * ```php
 * 'parse' => fn($value) => (int)round((float)str_replace(',', '.', $value) * 100) // euros to cents
 * ```
 *
 * @param callable|null $parse function ($value, $element): mixed
 * @return $this|callable|null
 */
    public function parse($parse = null) {
        if (func_num_args() === 0) {
            return $this->_parse;
        }
        if ($parse !== null && !is_callable($parse)) {
            throw new FormException(sprintf('The "parse" option of element "%s" takes a callable.', $this->_name));
        }
        $this->_parse = $parse;
        return $this;
    }

/**
 * Get/set the format callback: the model's value to the UI's. It runs on
 * the value of the model or the default, and on a submitted value that is
 * valid (already parsed), after the element type's own; not on null.
 *
 * ```php
 * 'format' => fn($cents) => number_format($cents / 100, 2, ',', '') // cents to euros
 * ```
 *
 * @param callable|null $format function ($value, $element): mixed
 * @return $this|callable|null
 */
    public function format($format = null) {
        if (func_num_args() === 0) {
            return $this->_format;
        }
        // A string is not taken as a function name: 'd/m/Y' is a date format
        if ($format !== null && (is_string($format) || !is_callable($format))) {
            throw new FormException(sprintf('The "format" option of element "%s" takes a callable (the model value to the UI\'s); the format of a date is the option "dateFormat" (since NataPHP 3.0).', $this->_name));
        }
        $this->_format = $format;
        return $this;
    }

/**
 * The element type's parse: the submitted value (UI) to the model's,
 * before the parse callback. Not called for an empty value.
 *
 * @param mixed $value Submitted value (it may be an array)
 * @return mixed
 */
    protected function _parseValue($value) {
        return $value;
    }

/**
 * The element type's format: the model's value to the UI's, before the
 * format callback. Not called for null.
 *
 * @param mixed $value Model value
 * @return mixed
 */
    protected function _formatValue($value) {
        return $value;
    }

/**
 * Parse the submitted value, once: what the validation checks and the
 * model gets. The value as submitted is kept, to show it again next to
 * its error.
 *
 * @return void
 */
    protected function _parseSubmitted(): void {
        if ($this->_parsed || !$this->_data->submitted()) {
            return;
        }
        $this->_parsed = true;

        $value = $this->_data->request();
        if ($this->isEmpty($value)) {
            return;
        }
        $this->_submittedValue = $value;

        $value = $this->_parseValue($value);
        if ($this->_parse !== null) {
            $value = call_user_func($this->_parse, $value, $this);
        }
        $this->_data->request($value);
        $this->_value = null;
    }

/**
 * Format a model value for the UI (not null).
 *
 * @param mixed $value Model value
 * @return mixed
 */
    protected function _formatted($value) {
        if ($value === null) {
            return $value;
        }
        $value = $this->_formatValue($value);
        if ($this->_format !== null) {
            $value = call_user_func($this->_format, $value, $this);
        }
        return $value;
    }

/**
 * Get/set label's required field cue (`label()->cue()`).
 *
 * @param string|null $requiredLabelCue Required cue
 * @return $this|string
 */
    public function requiredLabelCue($requiredLabelCue = null) {
        if ($requiredLabelCue === null) {
            return $this->label()->cue();
        }
        $this->label()->cue($requiredLabelCue);
        return $this;
    }

/**
 * Get/Set show when.
 *
 * @param bool $showWhen
 * @return $this|bool
 */
    public function showWhen(?bool $showWhen = null) {
        return $this->_property('_showWhen', $showWhen);
    }

/**
 * Get/Set hide when.
 *
 * @param bool $hideWhen
 * @return $this|bool
 */
    public function hideWhen(?bool $hideWhen = null) {
        return $this->_property('_hideWhen', $hideWhen);
    }

/**
 * Get/Set value type.
 *
 * @param string $valueType
 * @return $this|string
 */
    public function valueType($valueType = null) {
        if ($valueType !== null) {
            $this->data()->type($valueType);
        }
        return $this->_property('_valueType', $valueType);
    }

/**
 * Get/set property name in instance.
 *
 * @param bool $propertyName Name of the property to set/get
 * @param mixed $value Value of property
 * @return $this|bool
 */
    protected function _property($propertyName, $value = null) {
        if ($value === null) {
            $value = $this->{$propertyName};

            if ($value !== null && $value instanceof Closure) {
                $this->{$propertyName} = $value($this, $this->_groupRow);
            }

            return $this->{$propertyName};
        }
        $this->{$propertyName} = $value;
        return $this;
    }

/**
 * Get/set element's attributes.
 *
 * @return \Nata\Form\Attributes
 */
    public function attributes() {
        if ($this->_attributes === null) {
            $this->_attributes = new Attributes($this);
        }
        return $this->_attributes;
    }

/**
 * Alias/short hand for attributes.
 *
 * @return \Nata\Form\Attributes
 */
    public function attrs() {
        return $this->attributes();
    }

/**
 * Get/set element's attributes.
 *
 * @return \Nata\Form\ElementAttribute
 */
    public function options() {
        if (!($this->_options instanceof OptionRegistry)) {
            $options = $this->_options;

            $this->_options = new OptionRegistry($this);

            if ($options !== null) {
                $this->_options->loadAll($options);
            }

            unset($options);
        }
        return $this->_options;
    }

/**
 * Get/set element's model value.
 *
 * @param mixed $value Value to set
 * @return $this|mixed
 */
    public function data($value = null) {
        if (func_num_args() === 0) {
            return $this->_data;
        }

        $this->_data->request($value);

        return $this;
    }

/**
 * Get element's input default value.
 *
 * @return mixed
 */
    public function defaultValue() {
        return $this->_defaultValue;
    }

/**
 * Get/set element's input value.
 *
 * @param mixed $value Input value to set
 * @return $this|mixed
 */
    public function value($value = null) {
        if ($value === null) {
            if ($this->_value === null) {
                if ($this->_data->submitted() && !$this->disabled() && !$this->readOnly()) {
                    if ($this->_submittedValue === null || $this->_isValid === null) {
                        // Not parsed (empty) or not validated yet: as is,
                        // and not kept, for the parse to come
                        return $this->_data->typecast();
                    }
                    // Invalid: as the user typed it, next to its error;
                    // valid: the parsed value, formatted for the UI
                    $this->_value = $this->_isValid
                        ? $this->_formatted($this->_data->typecast())
                        : $this->_data->typecast($this->_submittedValue);
                } elseif ($this->_data->model() !== null) {
                    $this->_value = $this->_formatted($this->_data->model());
                } else {
                    $this->_value = $this->_formatted($this->_defaultValue);
                }
            }
            return $this->_value;
        }

        $this->_value = $value;

        return $this;
    }

/**
 * Sanitize the data.
 *
 * @param string|array $data Data to be sanitized
 * @param array $options Options
 * @return string|array Data sanitized
 */
    public function _sanitizer($data, array $options = []) {
        $options += [
            'connection' => false,
            'odd_spaces' => true,
            'remove_html' => false,
            'encode' => true,
            'dollar' => false,
            'carriage' => false,
            'unicode' => false,
            'escape' => false,
            'backslash' => false
        ];
        return Sanitize::clean($data, $options);
    }

/**
 * Get value output sanitized to be presented on HTML view/template.
 *
 * @param array $filter Filtering options
 * @return string|array Value output sanitized
 */
    public function getValueOutput(array $filter = []) {
        return $this->_sanitizer($this->value(), $filter);
    }

/**
 * Check if element is valid.
 *
 * @param bool $isValid Set validation state
 * @return bool
 */
    public function isValid(?bool $isValid = null): bool|Element {
        if ($isValid === null) {
            if ($this->disabled() || $this->readOnly()) {
                return true;
            }

            if ($this->_isValid === null) {
                $this->_parseSubmitted();
                $requestData = $this->_data->request();
                $this->_isValid = $this->_isValid($requestData);
                $this->_value = null; // shown as parsed and valid, or as typed
            }

            return $this->_isValid;
        }

        $this->_isValid = $isValid;

        return $this;
    }

/**
 * Call validation rules.
 *
 * @param mixed $data Data to validate
 * @return bool
 */
    protected function _isValid($data) {
        // Custom validation
        if (is_callable($this->_validation)) {
            $validation = $this->_validation;
            $isValid = $validation($this, $this->_groupRow);
            if (is_bool($isValid)) {
                return $isValid;
            }

            // If callback sets error with other than NULL,
            // it will return the result.
            if ($this->_error !== null) {
                return !$this->_error;
            }
        }

        if ($this->isEmpty($data)) {
            if ($this->isRequired()) {
                $this->_error = $this->required();
                return false;
            }
            return true;
        }

        // A field of one value (text, email...) posted as name[]=...: an
        // error, not an array saved in its place
        if (is_array($data) && !$this->_acceptsArray()) {
            $this->_error = __('Invalid value.');
            return false;
        }

        // The type's validation first: no length of a number that is none.
        // A type's helper may set the error itself (Upload).
        $error = $this->_validate($data);
        if ($error !== null) {
            $this->_error = $error;
        }
        if ($this->_error !== null) {
            return false;
        }

        $hasRules = $this->_length || $this->_minLength || $this->_maxLength || $this->_between || $this->_match;
        if (!$hasRules) {
            return $this->_error === null;
        }

        // The length and match rules apply to each value of an array (a
        // translatable field), instead of throwing a FormException
        foreach (is_array($data) ? $data : [$data] as $value) {
            if (is_array($data)) {
                if (is_array($value) || is_object($value)) {
                    $this->_error = __('Invalid value.');
                    return false;
                }
                $value = (string)$value;
                if ($value === '') {
                    continue; // as an empty field, which is not checked either
                }
            }

            if ($this->_length && !$this->hasLength($value)) {
                return false;
            }

            if ($this->_minLength && !$this->hasMinLength($value)) {
                return false;
            }

            if ($this->_maxLength && !$this->hasMaxLength($value)) {
                return false;
            }

            if ($this->_between && !$this->isBetween($value)) {
                return false;
            }

            if ($this->_match && !$this->matches($value)) {
                return false;
            }
        }

        return $this->_error === null;
    }

/**
 * Check if element has error.
 *
 * @return boolean
 */
    public function hasError() {
        return !empty($this->_error);
    }

/**
 * Check if field is required.
 *
 * @return boolean True if is required, false otherwise
 */
    public function isRequired() {
        $required = $this->required();
        return !empty($required);
    }

/**
 * Check if data is empty.
 *
 * @param string|array $data Data to check if it's empty
 * @return boolean True if is empty, false otherwise
 */
    public function isEmpty($data = null) {
        if ($data === ' ') {
            return true;
        }

        if (func_num_args() === 0) {
            $data = $this->_getData($data);
        }

        if ($this->_empty instanceof Closure) {
            $empty = $this->_empty;
            return $empty($data, $this, $this->_groupRow);
        }

        if (is_array($data)) {
            $data = Hash::filter($data);
            return empty($data);
        }

        if (is_bool($data)) {
            return false;
        }

        return !Validation::notEmpty($data);
    }

/**
 * Check if value matches given length
 *
 * @param mixed $data Check data length
 * @return boolean True if is has required length, false otherwise
 */
    public function hasLength($data = null) {
        $data = $this->_getData($data);

        if (is_array($data)) {
            $this->_throwArrayValueException(__FUNCTION__);
        }

        if ($this->_length && !(mb_strlen((string)$data) === $this->_length)) {
            $this->_error = __('Must have %d characters.', array($this->_length));
            return false;
        }

        return true;
    }

/**
 * Check if data has required minimum length.
 *
 * @param mixed $data Check data minimum length
 * @return boolean True if is has minimum length, false otherwise
 */
    public function hasMinLength($data = null) {
        $data = $this->_getData($data);

        if (is_array($data)) {
            $this->_throwArrayValueException(__FUNCTION__);
        }

        $min = $this->_minLength;

        if ($min && !Validation::minLength($data, $min)) {
            $this->_error = __('%s has %d characters. Must have at least %d characters.', array((string)$this->label(), mb_strlen((string)$data), $min));
            return false;
        }

        return true;
    }

/**
 * Check if data has required maximum length.
 *
 * @param mixed $data Check data maximum length
 * @return boolean True if is has maximum length, false otherwise
 */
    public function hasMaxLength($data = null) {
        $data = $this->_getData($data);
        if (is_array($data)) {
            $this->_throwArrayValueException(__FUNCTION__);
        }
        $max = $this->_maxLength;
        if ($max && !Validation::maxLength($data, $max)) {
            $this->_error = __('%s has %d characters. Must have at most %d characters.', array((string)$this->label(), mb_strlen((string)$data), $max));
            return false;
        }
        return true;
    }

/**
 * Check if characters count is between given min and max.
 *
 * @param mixed $data Check data between min and max length
 * @return boolean True if successful, false otherwise
 */
    public function isBetween($data = null) {
        $data = $this->_getData($data);
        if (is_array($data)) {
            $this->_throwArrayValueException(__FUNCTION__);
        }
        $between = $this->_between;
        if ($between) {
            list($min, $max) = $between;
            if (!Validation::between($data, $min, $max)) {
                $this->_error = __('%s must have between %d and %d characters. At the moment has %d.', array(
                    (string)$this->label(),
                    $min,
                    $max,
                    mb_strlen((string)$data)
                ));
                return false;
            }
        }
        return true;
    }

/**
 * Check if value is equal to data or matches regex pattern given.
 *
 * @param mixed $data Check data matches regex rule
 * @return boolean True if matches, false otherwise
 */
    public function matches($data = null) {
        $data = $this->_getData($data);

        if (is_array($data)) {
            $this->_throwArrayValueException(__FUNCTION__);
        }

        $match = $this->_match;

        if (!empty($match)) {
            if ($match === $data) {
                return true;
            } elseif (!Validation::custom($data, $match)) {
                $this->_error = __('The value doesn\'t match.', array((string)$this->label(), $match));
                return false;
            }
        }

        return true;
    }

/**
 * Get data to be validaded.
 *
 * @param mixed $data Data to validate
 * @return mixed
 */
    protected function _getData($data) {
        if ($data === null) {
            $data = $this->value();
        }
        return $data;
    }

/**
 * Throw array as value exception.
 *
 * @param string $method Method name
 * @throws \FormException
 */
    private function _throwArrayValueException($method) {
        throw new FormException(sprintf(
            '"%s" does not support an array as value in "%s".',
            $method,
            get_class($this)
        ));
    }

/**
 * Get/Set list of available languages.
 *
 * @param string|array $languages Languages
 * @return array
 */
    public function languages($languages = null) {
        if ($languages === null) {
            if ($this->_languages === null) {
                $this->_languages = I18n::available();
            }
            return $this->_languages;
        }
        return $this->_languages;
    }

/**
 * Array of some properties.
 *
 * @return array
 */
    public function toArray() {
        return [
            'isValid' => $this->isValid(),
            'isEmpty' => $this->isEmpty(),
            'vartype' => $this->data()->type(),
            'error' => $this->_error,
            'value' => $this->value(),
            'required' => $this->required(),
            'id' => $this->attributes()->id()
        ];
    }

/**
 * __debugInfo.
 *
 * @return array
 */
    public function __debugInfo() {
        return $this->toArray();
    }

/**
 * Render the whole field (label, control, description, error) with the
 * theme's field template.
 *
 * Options apply to this render only (the element does not change): class,
 * replace_class, attrs, label (text, false or 'placeholder'), description,
 * placeholder, layout, field_class, widget, widget_options, show_required,
 * theme. See src/Form/README.md.
 *
 * @param array $options Render options
 * @return string
 */
    public function render(array $options = []) {
        return Renderer::field($this, $options);
    }

/**
 * Render the control only (the input, select…), without label or error.
 *
 * @param array $options Render options (as render())
 * @return string
 */
    public function control(array $options = []): string {
        return Renderer::control($this, $options);
    }

/**
 * The `$field` the field template gets (without the control), for a custom
 * renderer.
 *
 * @param array $options Render options (as render())
 * @return array
 */
    public function fieldData(array $options = []): array {
        return Renderer::fieldData($this, $options);
    }

/**
 * Whether the element is rendered at all ('render' => false: never).
 *
 * @return bool
 */
    public function renderable(): bool {
        return $this->_render !== false;
    }

/**
 * Prepare the element for a render: the show/hide conditions and the
 * `<name>.beforeRender` event (where elements set their attributes).
 *
 * @param \Nata\Form\Theme|null $theme Theme of the render (renderTheme())
 * @return void
 */
    public function prepareRender(?Theme $theme = null): void {
        $this->_renderTheme = $theme;
        $this->attributes()->removeData('show-when')->removeData('hide-when');

        $showWhen = $this->_toggleVisibilityWhen($this->_showWhen);
        if (!empty($showWhen)) {
            $this->attributes()->addData('show-when', $showWhen);
        }

        $hideWhen = $this->_toggleVisibilityWhen($this->_hideWhen);
        if (!empty($hideWhen)) {
            $this->attributes()->addData('hide-when', $hideWhen);
        }

        $event = new Event($this->name() . '.beforeRender', $this);
        $this->eventManager()->dispatch($event);
    }

/**
 * Theme of the render being prepared (in beforeRender), or null.
 *
 * @return \Nata\Form\Theme|null
 */
    public function renderTheme(): ?Theme {
        return $this->_renderTheme;
    }

/**
 * After a render: the `<name>.afterRender` event.
 *
 * @return void
 */
    public function finishRender(): void {
        $event = new Event($this->name() . '.afterRender', $this);
        $this->eventManager()->dispatch($event);
    }

/**
 * Before validation.
 *
 * @param \Nata\Event\Event $event Event instance
 * @return \Nata\Event\Event
 */
    protected function _toggleVisibilityWhen($conditions) {
        $when = [];
        foreach ((array)$conditions as $fieldName => $value) {
            if (str_contains($fieldName, 'this.') && $this->_groupRow !== null) {
                [$dummy, $field] = explode('.', $fieldName);
                $element = $this->_groupRow->elements()->get($field);
            } else {
                $element = $this->_form->elements()->get($fieldName);
                if ($element === null) {
                    foreach ($this->_form->fieldsets() as $fieldset) {
                        if ($fieldset->elements()->has($fieldName)) {
                            $element = $fieldset->elements()->get($fieldName);
                            break;
                        }
                    }
                }
            }

            if ($element === null) {
                continue;
            }

            $when[$fieldName] = [
                'field' => $fieldName,
                'id' => $element->attributes()->id(),
                'value' => $value
            ];
        }
        return $when;
    }

/**
 * Before validation.
 *
 * @param \Nata\Event\Event $event Event instance
 * @return \Nata\Event\Event
 */
    public function beforeValidation($event) {}

/**
 * After validation.
 *
 * @param \Nata\Event\Event $event Event instance
 * @param bool $valid Form validation result
 * @return \Nata\Event\Event
 */
    public function afterValidation($event, $valid) {}

/**
 * Before render.
 *
 * @param \Nata\Event\Event $event Event instance
 * @return \Nata\Event\Event
 */
    public function beforeRender($event) {}

/**
 * After render.
 *
 * @param \Nata\Event\Event $event Event instance
 * @return \Nata\Event\Event
 */
    public function afterRender($event) {}

}
