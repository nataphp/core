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
use Nata\Event\Listener;
use Nata\ORM\Entity;
use Nata\Http\Request;
use Nata\Routing\Router;
use JsonSerializable;
use Nata\I18n\Time;
use FormException;

/**
 * Extends funcionality for form objects.
 */
class Form extends NataObject implements Listener, JsonSerializable {

/**
 * Default config.
 *
 * @var array
 */
    protected $_defaultConfig = [];

/**
 * Class name.
 *
 * @var string
 */
    private $_className;

/**
 * Form name.
 *
 * @var string
 */
    private $_form;

/**
 * Request instance.
 *
 * @var \Nata\Http\Request
 */
    private $_request;

/**
 * Request field naming the one field to validate (live validation).
 *
 * @var string
 */
    const VALIDATE_FIELD = '_validate_field';

/**
 * The form's own fields: posted and checked, never set on the record.
 *
 * @var string[]
 */
    const TECHNICAL_FIELDS = ['_csrfToken', '___timestamp'];

/**
 * Check fields with the server as they change (`data-live-validate`).
 *
 * @var bool
 */
    protected $_liveValidate = false;

/**
 * Field being validated alone: its HTML or dotted name; false: none.
 *
 * @var string|false|null
 */
    protected $_validateField;

/**
 * Element of the field validated alone.
 *
 * @var \Nata\Form\Element|null
 */
    protected $_validatedElement;

/**
 * Form action.
 * Accepts any valid Router::url() parameter.
 *
 * @var string|array
 */
    protected $_action;

/**
 * Request method.
 *
 * @var string
 * @link https://www.w3.org/TR/html401/interact/forms.html#adef-method
 */
    protected $_method = 'post';

/**
 * Enable AJAX form submittion.
 *
 * @var bool
 */
    protected $_ajax = true;

/**
 * Accept requests that carry files ($_FILES).
 *
 * Off by default: the Upload element sends its files to the storage on its
 * own, so a form post with $_FILES is refused. Turn it on for a plain
 * multipart form whose controller reads the file inputs itself (an AJAX form
 * is sent as JSON and cannot carry files, so use it with `ajax(false)`).
 *
 * @var bool
 */
    protected $_allowFiles = false;

/**
 * Duplicate data.
 *
 * @var bool
 */
    protected $_duplicate;

/**
 * Form id.
 *
 * @var string
 */
    protected $_id;

/**
 * Clear form if is valid.
 *
 * @var bool
 */
    protected $_clear = false;

/**
 * Disable form if is valid.
 *
 * @var bool
 */
    protected $_disable = false;

/**
 * Allow.
 *
 * @var bool
 */
    protected $_allow = false;

/**
 * Enable multi-language input on all
 * elements that support it.
 *
 * @var bool
 */
    protected $_translate = false;

/**
 * Repository data container.
 *
 * @var \Nata\Form\DataManager
 */
    protected $_dataManager;

/**
 * Data container.
 *
 * @var \Nata\ORM\Entity|array
 */
    protected $_data;

/**
 * Request form data.
 *
 * @var array
 */
    protected $_submittedData;

/**
 * Timestamp.
 *
 * @var int
 */
    protected $_timestamp;

/**
 * Form data flatten (not being keyed with form name).
 *
 * @var array
 */
    protected $_flattenData;

/**
 * If set to true, will check if user made changes to form
 * and if so, warn of possible data loss by leaving the
 * page without saving changes.
 *
 * @var bool
 */
    protected $_confirmPageLeave = false;

/**
 * ElementCollection instance.
 *
 * @var \Nata\Form\ElementCollection
 */
    private $_elements;

/**
 * ElementCollection instance.
 *
 * @var \Nata\Form\ElementCollection
 */
    private $_fieldsets;

/**
 * GroupCollection instance.
 *
 * @var \Nata\Form\GroupCollection
 */
    private $_groups;

/**
 * ButtonCollection instance.
 *
 * @var \Nata\Form\ButtonCollection
 */
    private $_buttons;

/**
 * Attributes instance.
 *
 * @var \Nata\Form\Attributes
 */
    private $_attributes;

/**
 * Form is valid.
 *
 * @var bool
 */
    protected $_isValid;

/**
 * The form's own error: one that belongs to no field.
 *
 * @var string|null
 */
    protected $_error;

/**
 * Form class alias in registry.
 *
 * @var string
 */
    private $_registryAlias;


/**
 * Construtor.
 *
 * @param array $config Form configuration
 * @return void
 */
    public function __construct(array $config = []) {
        Element::assertNoRemovedOptions($config, 'form "' . ($config['form'] ?? static::class) . '"');

        $config += [
            'className' => null,
            'form' => null,
            'id' => null,
            'data' => null,
            'timestamp' => null,
            'submittedData' => null,
            'action' => null,
            'method' => null,
            'ajax' => null,
            'allowFiles' => null,
            'duplicate' => null,
            'confirmPageLeave' => null,
            'refererUrl' => null,
            'flattenData' => false,
            'detectChanges' => false,
            'clear' => null,
            'disable' => null,
            'translate' => null,
            'registryAlias' => null,
            'fieldsets' => null,
            'elements' => null,
            'groups' => null,
            'buttons' => null,
            'liveValidate' => false,
            'attrs' => []
        ];

        $this->_className = $config['className'];
        $this->_registryAlias = $config['registryAlias'];
        $this->_form = $config['form'];
        $this->_data = $config['data'];
        $this->_request = Router::getRequest();
        $this->_submittedData = $config['submittedData'];
        $this->_duplicate = $config['duplicate'];
        $this->_confirmPageLeave = $config['confirmPageLeave'];
        $this->_flattenData = $config['flattenData'];
        $this->_liveValidate = (bool)$config['liveValidate'];

        // An option is applied when given, false included ('ajax' => false)
        if ($config['id'] !== null) {
            $this->id($config['id']);
        }
        if ($config['clear'] !== null) {
            $this->clear($config['clear']);
        }
        if ($config['disable'] !== null) {
            $this->disable($config['disable']);
        }
        if ($config['translate'] !== null) {
            $this->translate($config['translate']);
        }
        foreach (['fieldsets', 'elements', 'groups', 'buttons'] as $key) {
            if ($config[$key] !== null) {
                $this->_deprecated(sprintf('The "%s" option of a form has no effect and is deprecated: add them in initialize().', $key));
            }
        }
        if ($config['method'] !== null) {
            $this->_method = $config['method'];
        }
        if ($config['timestamp']) {
            $this->timestamp($config['timestamp']);
        }
        if ($config['ajax'] !== null) {
            $this->_ajax = (bool)$config['ajax'];
        }
        if ($config['allowFiles'] !== null) {
            $this->allowFiles($config['allowFiles']);
        }
        if ($config['action'] !== null) {
            $this->action($config['action']);
        }
        if ($config['attrs']) {
            $this->attributes()->set($config['attrs']);
        }

        if ($this->_request) {
            $this->_autoSetRefererUrl($config['refererUrl']);
        }

        $this->config($config);

        $this->initialize();
        if ((new \ReflectionMethod($this, 'startup'))->getDeclaringClass()->getName() !== self::class) {
            // strtok: an anonymous class's name goes on after a NUL byte
            $this->_deprecated(sprintf('%s::startup() is deprecated: use initialize().', strtok(static::class, "\0")));
        }
        $this->startup();

        if ($this->hasEntity() && $this->_data->id > 0) {
            $this->attributes()->addClass('edit');
        }

    }

/**
 * Pseudo-constructor.
 *
 * @param array $config Form configuration
 * @return void
 */
    public function initialize() {}

/**
 * Startup.
 *
 * @deprecated 3.2 Use initialize().
 * @return void
 */
    public function startup() {}

/**
 * Returns a list of all events that will fire in the model during it's lifecycle.
 * You can override this function to add you own listener callbacks
 *
 * @return array
 */
    public function implementedEvents() {
        return array(
            'Form.initialize' => 'initialize',
            'Form.startup' => 'startup',
            'Form.beforeValidation' => 'beforeValidation',
            'Form.afterValidation' => 'afterValidation',
            'Form.beforeRender' => 'beforeRender',
            'Form.afterRender' => 'afterRender',
            'Form.shutdown' => 'beforeShutdown'
        );
    }

/**
 * Get form class name.
 *
 * @return string Form class name
 */
    public function className() {
        return $this->_className;
    }

/**
 * Get registry alias.
 *
 * @return string Registry alias
 */
    public function registryAlias() {
        return $this->_registryAlias;
    }

/**
 * Get/Set form name.
 *
 * @param string $form Form name
 * @return string Form name
 */
    public function form($form = null) {
        if ($form === null) {
            return $this->_form;
        }
        $this->_form = $form;
        return $this;
    }

/**
 * Get/Set HTTP request instance.
 *
 * @param \Nata\Http\Request $request Request
 * @return \Nata\Http\Request Request
 */
    public function request(?Request $request = null) {
        if ($request === null) {
            return $this->_request;
        }
        $this->_request = $request;
        return $this;
    }

/**
 * Clear form after validation.
 *
 * @param bool $clear Clear form
 * @return bool|$this
 */
    public function clear($clear = null) {
        if ($clear === null) {
            return $this->_clear;
        }
        $this->_clear = $clear;
        return $this;
    }

/**
 * Disable form after validation.
 *
 * @param bool $disable Disable form
 * @return bool|$this
 */
    public function disable($disable = null) {
        if ($disable === null) {
            return $this->_disable;
        }
        $this->_disable = $disable;
        if ($this->_attributes !== null) {
            if ($disable === true) {
                $this->_attributes->set('disabled', 'disabled');
            } else {
                $this->_attributes->remove('disabled');
            }
        }
        return $this;
    }

/**
 * Duplicate form data.
 *
 * @param bool $duplicate Duplicate form data
 * @return bool|$this
 */
    public function duplicate($duplicate = null) {
        if ($duplicate === null) {
            return $this->_duplicate;
        }
        $this->_duplicate = $duplicate;
        return $this;
    }

/**
 * Translate fields.
 *
 * @param bool $translate Disable form
 * @deprecated 3.2 No effect: use the elements' translate option.
 * @return bool|$this
 */
    public function translate($translate = null) {
        $this->_deprecated('Form::translate() has no effect and is deprecated: use the elements\' translate option.');
        if ($translate === null) {
            return $this->_translate;
        }
        $this->_translate = $translate;
        return $this;
    }

/**
 * Get/Set form data timestamp.
 *
 * @param int|string|Time $timestamp Data timestamp
 * @return int|string|Time|$this
 */
    public function timestamp($timestamp = null) {
        if ($timestamp === null) {
            return $this->_timestamp;
        }

        if (!($timestamp instanceof Time)) {
            $timestamp = new Time($timestamp);
        }

        $this->_timestamp = $timestamp;

        $this->elements()->load([
            'type' => 'hidden',
            'name' => '___timestamp',
            'value' => $timestamp->timestamp()
        ]);

        return $this;
    }

/**
 * Get/Set list of field names that are allowed to be added
 * to 'data'.
 *
 * @param string|array $allow Allowed field(s)
 * @deprecated 3.2 No effect.
 * @return array|$this
 */
    public function allow($allow = null) {
        $this->_deprecated('Form::allow() has no effect and is deprecated.');
        if ($allow === null) {
            return $this->_allow;
        }
        $this->_allow = $allow;
        return $this;
    }

/**
 * Get/Set list of fields that are allowed .
 *
 * @param string $form Form name
 * @deprecated 3.2 No effect.
 * @return string Form name
 */
    public function deny($deny = null) {
        $this->_deprecated('Form::deny() has no effect and is deprecated.');
        return $this;
    }

/**
 * Get/Set form action.
 * Valid Router::url() argument.
 *
 * @param string|array $action Form action
 * @return string|\Nata\Form\Form
 */
    public function action($action = null) {
        if ($action === null) {
            if ($this->_action === null) {
                $this->_action = Router::url();
                $query = $this->_request->query();
                if (!empty($query)) {
                    $this->_action .= '?' . http_build_query($query);
                }
            }
            return $this->_action;
        }
        $this->_action = Router::url($action);
        if ($this->_attributes !== null) {
            $this->_attributes->set('action', $this->_action);
        }
        return $this;
    }

/**
 * Get/Set request method.
 *
 * @param string $method Form method
 * @return string|\Nata\Form\Form
 */
    public function method($method = null) {
        if ($method === null) {
            return $this->_method;
        }
        $this->_method = $method;
        if ($this->_attributes !== null) {
            $this->_attributes->set('method', $method);
        }
        return $this;
    }

/**
 * Get/Set AJAX option state.
 * Allows to enable/disable form AJAX submittion.
 *
 * @param bool $ajax Form AJAX submittion
 * @return \Nata\Form\Form|bool
 */
    public function ajax($ajax = null) {
        if ($ajax === null) {
            return $this->_ajax;
        }
        $this->_ajax = $ajax;
        if ($this->_attributes !== null) {
            if ($ajax) {
                $this->_attributes->addClass('form-ajax');
            } else {
                $this->_attributes->removeClass('form-ajax');
            }
        }
        return $this;
    }

/**
 * Get/Set whether the form accepts requests carrying files ($_FILES).
 * Turning it on also sets `enctype="multipart/form-data"`.
 *
 * @param bool|null $allowFiles Accept files
 * @return \Nata\Form\Form|bool
 */
    public function allowFiles($allowFiles = null) {
        if ($allowFiles === null) {
            return $this->_allowFiles;
        }
        $this->_allowFiles = (bool)$allowFiles;
        // Attributes not built yet get it when they are (attributes()); they
        // need the request, which a form may not have while it is set up.
        if ($this->_attributes !== null) {
            if ($this->_allowFiles) {
                $this->_attributes->set('enctype', 'multipart/form-data');
            } else {
                $this->_attributes->remove('enctype');
            }
        }
        return $this;
    }

/**
 * Get/Set form id.
 *
 * @param string $form Form name
 * @return string Form name
 */
    public function id($id = null) {
        if ($id === null) {
            if ($this->_id === null) {
                $this->_id = $this->form();
            }
            return $this->_id;
        }
        $this->_id = $id;
        return $this;
    }

/**
 * Removed in 3.0: the theme is the app's (Configure 'Form.theme') or the
 * template's ({Form->open theme=…}).
 *
 * @throws \FormException
 */
    public function theme($theme = null) {
        throw new FormException("Form::theme() was removed in NataPHP 3.0: set Configure 'Form.theme', or {Form->open theme=…}.");
    }

/**
 * Removed in 3.0: the layout is the template's ({Form->open layout=…}).
 *
 * @throws \FormException
 */
    public function layout($layout = null) {
        throw new FormException('Form::layout() was removed in NataPHP 3.0: use {Form->open layout=…} or the render option layout.');
    }

/**
 * Removed in 3.0: the label width is the theme's horizontal.tpl.
 *
 * @throws \FormException
 */
    public function columnSize($columnSize = null) {
        throw new FormException("Form::columnSize() was removed in NataPHP 3.0: the label width is the theme's horizontal.tpl.");
    }

/**
 * Removed in 3.0: the render option label='placeholder'.
 *
 * @throws \FormException
 */
    public function labelAsPlaceholder($labelAsPlaceholder = null) {
        throw new FormException("Form::labelAsPlaceholder() was removed in NataPHP 3.0: use the render option label='placeholder'.");
    }
/**
 * Get/Set confirm page leave setting.
 *
 * @param bool $confirmPageLeave Confirm page leave
 * @return bool|$this true if confirm page leave, false otherwise
 */
    public function confirmPageLeave($confirmPageLeave = null) {
        if ($confirmPageLeave === null) {
            return $this->_confirmPageLeave;
        }
        $this->_confirmPageLeave = $confirmPageLeave;
        if ($this->_attributes !== null) {
            $this->_attributes->set('data-confirm-page-leave', $confirmPageLeave);
        }
        return $this;
    }

/**
 * Check if form data is an entity.
 *
 * @return bool True if is entity, false otherwise
 */
    public function hasEntity() {
        return ($this->_data instanceof Entity);
    }

/**
 * Get form data from \Nata\Form\DataManager.
 *
 * @param string $property Property data to get
 * @return mixed
 */
    public function data($property = null) {
        $manager = $this->dataManager();
        $data = $manager->model();
        if ($property === null) {
            return $data->extract();
        }
        if (is_string($property)) {
            return $data->get($property);
        }
        if ($this->_dataManager) {
            $manager->model($property);
        } else {
            $this->_data = $property;
        }
        return $this;
    }

/**
 * Get form \Nata\Form\DataManager instance.
 *
 * @return \Nata\Form\DataManager
 */
    public function dataManager() {
        if ($this->_dataManager === null) {
            $submittedData = $this->submittedData();
            $this->_dataManager = new DataManager(array(
                'duplicate' => $this->_duplicate,
                'model' => $this->_data,
                'request' => $submittedData
            ));
        }
        return $this->_dataManager;
    }

/**
 * Get/set form request data.
 *
 * @return array Request's data
 */
    public function submittedData($submittedData = null) {
        if (func_num_args() === 0) {
            $form = $this->form();
            if ($this->_submittedData === null) {
                $request = $this->_request;
                if ($request->is('get')) {
                    $this->_submittedData = $this->_flattenData ? $request->query() : $request->query($form);
                } else {
                    $this->_submittedData = $this->_flattenData ? $request->data() : $request->data($form);
                    if ($this->_submittedData && $this->_flattenData === false) {
                        $request->data($this->_submittedData);
                        $request->data($form, null);
                    }
                }
            } elseif ($this->_flattenData === false && isset($this->_submittedData[$form])) {
                $this->_submittedData = $this->_submittedData[$form];
            }
            return $this->_submittedData;
        }

        $this->_submittedData = $submittedData;

        return $this;
    }

/**
 * True to process data without the form name as key.
 *
 * @param bool $flattenData Flatten data
 * @return bool Flatten data
 */
    public function flattenData($flattenData = null) {
        if ($flattenData === null) {
            return $this->_flattenData;
        }
        $this->_flattenData = $flattenData;
        return $this;
    }

/**
 * Add an element, a button or a group to the form, and return it.
 *
 * - `add(['name' => 'email', 'element' => 'email'])`: an element;
 * - `add('email', ['element' => 'email'])`: the same, by name;
 * - `add(['name' => 'save', 'type' => 'submit'])`: a button (`type`
 *   button, submit or link, or a `button` key);
 * - `add(['group' => 'items', 'elements' => [...]])`: a group.
 *
 * `add('items', [list of elements], [config])` still adds a group, but is
 * deprecated: use addGroup().
 *
 * @param string|array $name Name, or the configuration
 * @param array $elements Configuration of the element named $name; a list
 *     of element configurations makes a group (deprecated)
 * @param array $config Group configuration (deprecated form)
 * @return \Nata\Form\Element|\Nata\Form\Button|\Nata\Form\Group
 */
    public function add($name, $elements = [], $config = []) {
        if (!is_array($name) && !empty($elements) && array_is_list($elements)) {
            trigger_error(sprintf('Form::add(\'%s\', [elements]) adding a group is deprecated: use addGroup([\'group\' => \'%1$s\', \'elements\' => [...]]).', $name), E_USER_DEPRECATED);
            return $this->groups()->load(['group' => $name, 'elements' => $elements] + $config);
        }
        if (!is_array($name)) {
            $name = ['name' => $name] + (array)$elements;
        }
        if (isset($name['group'])) {
            return $this->groups()->load($name);
        }
        if (isset($name['button']) || (isset($name['type']) && in_array($name['type'], ['button', 'submit', 'link'], true))) {
            return $this->buttons()->load($name);
        }
        return $this->elements()->load($name);
    }

/**
 * Add new fieldset.
 *
 * @param string|array $fieldset Fieldset name string or config
 * @param array $config Fieldset configuration
 * @return \Nata\Form\Fieldset
 */
    public function addFieldset($fieldset, $config = array()) {
        return $this->fieldsets()->load($fieldset, $config);
    }

/**
 * Add new element.
 *
 * @param string|array $element Element unique name or config array
 * @param array $config Element configuration
 * @return \Nata\Form\Element
 */
    public function addElement($element, $config = array()) {
        return $this->elements()->load($element, $config);
    }

/**
 * Add new group.
 *
 * @param string|array $group Group unique name or config array
 * @param array $config Group configuration
 * @return \Nata\Form\Group
 */
    public function addGroup($group, $config = array()) {
        return $this->groups()->load($group, $config);
    }

/**
 * Add new button.
 *
 * @param string|array $button Button unique name or config array
 * @param array $config Button configuration
 * @return \Nata\Form\Button
 */
    public function addButton($button, $config = array()) {
        return $this->buttons()->load($button, $config);
    }

/**
 * Fieldset collection instance.
 *
 * @return \Nata\Form\FieldsetCollection
 */
    public function fieldsets() {
        if ($this->_fieldsets === null) {
            $this->_fieldsets = new FieldsetCollection($this);
        }
        return $this->_fieldsets;
    }

/**
 * Elements Collection instance.
 *
 * @return \Nata\Form\ElementCollection
 */
    public function elements() {
        if ($this->_elements === null) {
            $this->_elements = new ElementCollection($this);
        }
        return $this->_elements;
    }

/**
 * Groups collection instance.
 *
 * @return \Nata\Form\GroupCollection
 */
    public function groups() {
        if ($this->_groups === null) {
            $this->_groups = new GroupCollection($this);
        }
        return $this->_groups;
    }

/**
 * Buttons collection instance.
 *
 * @return \Nata\Form\ButtonCollection
 */
    public function buttons() {
        if ($this->_buttons === null) {
            $this->_buttons = new ButtonCollection($this);
        }
        return $this->_buttons;
    }

/**
 * Get/set form's attributes.
 *
 * @return \Nata\Form\Attributes
 */
    public function attributes() {
        if ($this->_attributes === null) {
            $this->_attributes = new Attributes($this);
            $this->_attributes->set([
                'action' => $this->action(),
                'method' => $this->method(),
                'name' => $this->form(),
                'class' => [
                    'nata',
                    'form-' . $this->form()
                ],
                'role' => 'form',
                'novalidate' => true,
                'data-form' => $this->form(),
                'data-confirm-page-leave' => $this->confirmPageLeave(),
                'id' => 'form-' . $this->id()
            ]);

            if ($this->disable() === true) {
                $this->_attributes->set('disabled', 'disabled');
            }

            if ($this->ajax()) {
                $this->_attributes->addClass('form-ajax');
            }

            if ($this->_allowFiles) {
                $this->_attributes->set('enctype', 'multipart/form-data');
            }

            if ($this->_liveValidate) {
                $this->_attributes->addData('live-validate', 1);
            }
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
 * Render the form's fields, groups, fieldsets and buttons (not the <form>
 * tag: that is the helper's {Form->open}/{Form->close}).
 *
 * @param array $options 'theme' and 'layout' of this render (default: the
 *     ones being rendered, or Configure 'Form.theme')
 * @return string
 */
    public function render(array $options = []) {
        $this->attributes()->addData('detect-changes', $this->config('detectChanges'));

        Renderer::push($options['theme'] ?? null, $options['layout'] ?? null);
        try {
            $this->dispatchEvent('Form.beforeRender');

            // The form's own elements and groups too when it has fieldsets:
            // the hidden fields (_csrfToken, ___timestamp) are among them
            $html = $this->fieldsets()->render();
            $html .= $this->elements()->render();
            $html .= $this->groups()->render();
            $html .= $this->buttons()->render();

            $this->dispatchEvent('Form.afterRender');
        } finally {
            Renderer::pop();
        }

        return $html;
    }

/**
 * Check if form is empty.
 *
 * @return bool
 */
    public function isEmpty() {
        if (!$this->submitted()) {
            return true;
        }
        $empty = true;

        if (!$this->fieldsets()->isEmpty() && $empty) {
            $empty = false;
        }
        if (!$this->elements()->isEmpty() && $empty) {
            $empty = false;
        }
        if (!$this->groups()->isEmpty() && $empty) {
            $empty = false;
        }
        return $empty;
    }

/**
 * Check if form was submitted.
 *
 * @return bool
 */
    public function submitted() {
        return $this->submittedData() !== null;
    }

/**
 * Check if form data is outdated.
 * This will use the 'timestamp' option.
 *
 * @return bool
 */
    public function outdated() {
        $timestamp = $this->timestamp();
        if (!$timestamp || !$this->submitted()) {
            return false;
        }
        $formTimestamp = $this->dataManager()->request->get('___timestamp');
        if (!($formTimestamp > 0)) {
            return true;
        }

        return $timestamp->timestamp() > $formTimestamp;
    }

/**
 * Check if form was validated already.
 *
 * @return bool True if validated, false otherwise
 */
    public function validated() {
        return is_bool($this->_isValid);
    }

/**
 * Form validation.
 *
 * @param callable $callback Anonymous function to execute if form validates successfully
 * @return boolean True if valid, false otherwise
 */
    public function isValid($callback = null) {
        if ($callback !== null) {
            $this->_deprecated('The callback of Form::isValid() is never called and is deprecated: test the result instead.');
        }
        if ($this->validateField()) {
            return $this->_isValidField();
        }
        if ($this->_isValid === null) {
            $valid = true;
            if (!$this->submitted()) {
                return false;
            }

            $this->dispatchEvent('Form.beforeValidation');

            if (!$this->fieldsets()->isValid() && $valid) {
                $valid = false;
            }
            if (!$this->elements()->isValid() && $valid) {
                $valid = false;
            }
            if (!$this->groups()->isValid() && $valid) {
                $valid = false;
            }

            if (!empty($_FILES) && !$this->_allowFiles) {
                $valid = false;
                $this->_error = __('This form does not accept files.');
            }

            $event = $this->dispatchEvent('Form.afterValidation', compact('valid'));
            // One rule: a form with an error anywhere is not valid, whether the
            // error came from the validation or was set in afterValidation()
            $this->_isValid = $event->data('valid') && !$this->_hasErrors();
        }
        return $this->_isValid;
    }

/**
 * Get/set live validation: the fields are checked with the server as they
 * change (`data-live-validate` on the form; an element can opt in or out
 * with its own `liveValidate`).
 *
 * @param bool|null $liveValidate Live validation
 * @return bool|$this
 */
    public function liveValidate($liveValidate = null) {
        if ($liveValidate === null) {
            return $this->_liveValidate;
        }
        $this->_liveValidate = (bool)$liveValidate;
        if ($this->_attributes !== null) {
            $this->_attributes->addData('live-validate', $this->_liveValidate ? 1 : null);
        }
        return $this;
    }

/**
 * The field a live validation asks for (request field `_validate_field`,
 * the HTML name `form[email]` or the dotted one `email`), or null on a
 * normal submit.
 *
 * @param string|false|null $field Set the field (tests); false: none
 * @return string|null|$this
 */
    public function validateField($field = null) {
        if ($field !== null) {
            $this->_validateField = $field === '' ? false : $field;
            $this->_validatedElement = null;
            $this->_isValid = null;
            return $this;
        }
        if ($this->_validateField === null) {
            $this->_validateField = false;
            $request = $this->_request;
            if ($request && !$request->is('get') && $this->submitted()) {
                $value = $request->data(static::VALIDATE_FIELD);
                if (is_string($value) && $value !== '') {
                    $this->_validateField = $value;
                }
            }
        }
        return $this->_validateField === false ? null : $this->_validateField;
    }

/**
 * Validate only the field of a live validation. The form never counts as
 * valid (the action does not save), and the response has that field only.
 *
 * @return bool Always false
 */
    protected function _isValidField() {
        if ($this->_isValid === null) {
            $this->dispatchEvent('Form.beforeValidation');

            $this->_validatedElement = $this->_fieldElement($this->validateField());
            $valid = $this->_validatedElement ? $this->_validatedElement->isValid() : false;

            $this->dispatchEvent('Form.afterValidation', compact('valid'));
            $this->_isValid = false;
        }
        return false;
    }

/**
 * Element of a field name: `form[items][0][qty]`, `items.0.qty`, `email`;
 * the trailing parts of a translation or a list (`[pt]`, `[]`) are dropped
 * until an element is found.
 *
 * @param string $name Field name
 * @return \Nata\Form\Element|null
 */
    protected function _fieldElement($name) {
        $name = preg_replace('/\[\]$/', '', (string)$name);
        if (strpos($name, '[') !== false) {
            $parts = preg_split('/\]?\[|\]/', $name, -1, PREG_SPLIT_NO_EMPTY);
            if (!$this->_flattenData && $parts && $parts[0] === $this->_form) {
                array_shift($parts);
            }
        } else {
            $parts = explode('.', $name);
        }

        while ($parts) {
            $element = $this->_elementAt($parts);
            if ($element) {
                return $element;
            }
            array_pop($parts);
        }
        return null;
    }

/**
 * Element at a path: of the form, of a fieldset, or of a group row
 * (`group, index, field`).
 *
 * @param array $parts Path
 * @return \Nata\Form\Element|null
 */
    protected function _elementAt(array $parts) {
        $path = implode('.', $parts);
        if ($this->elements()->has($path)) {
            return $this->elements()->get($path);
        }
        foreach ($this->fieldsets()->get() as $fieldset) {
            if ($fieldset->elements()->has($path)) {
                return $fieldset->elements()->get($path);
            }
        }

        if (count($parts) >= 3 && ctype_digit((string)$parts[1])) {
            $groups = [$this->groups()];
            foreach ($this->fieldsets()->get() as $fieldset) {
                $groups[] = $fieldset->groups();
            }
            foreach ($groups as $collection) {
                if (!$collection->has($parts[0])) {
                    continue;
                }
                $row = $collection->get($parts[0])->rows((int)$parts[1]);
                $field = implode('.', array_slice($parts, 2));
                if ($row !== null && $row->elements()->has($field)) {
                    return $row->elements()->get($field);
                }
            }
        }
        return null;
    }

/**
 * Set/get referer URL.
 *
 * This is useful to save the URL that brought
 * the user to this form and get used on cancel buttons or
 * simply redirect to referer page after submittion.
 *
 * @param string $refererUrl Referer URL
 * @return string Referer URL
 */
    public function refererUrl($refererUrl = null) {
        $key = 'Form.' . $this->form() . '.refererUrl';
        $session = $this->_request->getSession();

        if ($refererUrl === null) {
            return $session->read($key);
        }

        $session->write($key, $refererUrl);

        return $this;
    }

/**
 * Consume referer URL.
 *
 * @return string Referer URL
 */
    public function consumeRefererUrl() {
        $session = $this->_request->getSession();

        $key = 'Form.' . $this->form() . '.refererUrl';
        $redir = $session->read($key);
        if ($redir) {
            $session->delete($key);
        }
        return $redir;
    }

/**
 * Set automatically the referer URL.
 *
 * This is useful to save the URL that brought
 * the user to this form and get used on cancel buttons or
 * simply redirect to referer page after submittion.
 *
 * @param string $refererUrl Referer URL
 * @return void
 */
    protected function _autoSetRefererUrl($refererUrl) {
        if ($this->submitted()) {
            return;
        }

        if ($refererUrl !== null) {
            return $this->refererUrl($refererUrl);
        }

        $session = $this->_request->getSession();

        $key = 'Form.' . $this->form() . '.refererUrl';
        $redir = $session->read($key);
        $referer = $this->_request->referer();
        $here = $this->_request->here(true);

        // Same
        if ($this->_getUrIPath($referer) === $this->_getUrIPath($here)) {
            return;
        }

        $session->write($key, $referer);
    }

/**
 * Set/get referer URL.
 *
 * This is useful to save the URL that brought
 * the user to this form and get used on cancel buttons or
 * simply redirect to referer page after submittion.
 *
 * @param string $refererUrl Referer URL
 * @return string Referer URL
 */
    protected function _getUrIPath($uri) {
        return parse_url($uri, PHP_URL_PATH);
    }

/**
 * Form to array.
 *
 * @return array
 */
    public function toArray() {
        if ($this->validateField()) {
            $element = $this->_validatedElement;
            return [
                'form' => $this->_form,
                'validateField' => $this->validateField(),
                'isValid' => false,
                'fieldsets' => [],
                'elements' => $element ? [$element->attrs()->id() => $element->toArray()] : [],
                'groups' => []
            ];
        }
        return [
            'form' => $this->_form,
            'timestamp' => $this->timestamp() ? $this->timestamp()->timestamp() : null,
            'clear' => $this->_clear,
            'disable' => $this->_disable,
            'isValid' => $this->_isValid === true && $this->_hasErrors() ? false : $this->_isValid,
            'error' => $this->_error,
            'refererUrl' => $this->refererUrl(),
            'fieldsets' => $this->fieldsets()->toArray(),
            'elements' => $this->elements()->toArray(),
            'groups' => $this->groups()->toArray()
        ];
    }

/**
 * Marks a field as invalid after the validation, with its message (an error
 * from the model, a rule that needs the database): the form is no longer
 * valid and the error reaches the JSON response.
 *
 * @param string $field Element name
 * @param string $message Error message
 * @return $this
 * @throws \InvalidArgumentException when the form has no such element
 */
    public function invalidate(string $field, string $message) {
        // The names a field is known by: `email`, an element of a fieldset by
        // its own name, a group row's as `items.2.qty` or `form[items][2][qty]`
        $element = $this->_elementAt(explode('.', $field)) ?? (strpos($field, '[') !== false ? $this->_fieldElement($field) : null);
        if (!$element) {
            throw new \InvalidArgumentException(sprintf('The form "%s" has no element "%s".', $this->_form, $field));
        }
        $element->error($message);
        $this->_isValid = false;

        return $this;
    }

/**
 * Get/set the form's own error, one that belongs to no field (a model error
 * on a column the form does not show, a refused request): the form is no
 * longer valid, the message goes in the JSON (`form.error`) and
 * {Form->open} shows it at the top of the form.
 *
 * @param string|null $message Error message
 * @return string|null|$this
 */
    public function error(?string $message = null) {
        if ($message === null) {
            return $this->_error;
        }
        $this->_error = $message;
        $this->_isValid = false;

        return $this;
    }

/**
 * Report a deprecated use (E_USER_DEPRECATED).
 *
 * @param string $message Message
 * @return void
 */
    protected function _deprecated(string $message) {
        trigger_error($message, E_USER_DEPRECATED);
    }

/**
 * Whether the form or any of its elements has an error now.
 *
 * @return bool
 */
    protected function _hasErrors() {
        return $this->_error !== null || $this->_hasElementErrors();
    }

/**
 * Whether an element has an error now: the form's own, a fieldset's, or a
 * group row's.
 *
 * @return bool
 */
    protected function _hasElementErrors() {
        $containers = [$this];
        foreach ($this->fieldsets()->get() as $fieldset) {
            $containers[] = $fieldset;
        }
        while ($containers) {
            $container = array_shift($containers);
            foreach ($container->elements()->get() as $element) {
                if ($element->hasError()) {
                    return true;
                }
            }
            foreach ($container->groups()->get() as $group) {
                foreach ((array)$group->rows() as $row) {
                    $containers[] = $row;
                }
            }
        }
        return false;
    }

/**
 * JSON serialization.
 *
 * @return array
 */
    public function jsonSerialize(): array {
        return $this->toArray();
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
