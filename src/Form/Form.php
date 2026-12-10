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

use Nata\Cache\Cache;
use Nata\Cache\RateLimiter;
use Nata\Core\Configure;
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
 * trapReason() of a form shown already sent.
 *
 * @var string
 */
    const TRAP_REPLAY = 'replay';

/**
 * trapReason() of a submission over the rate limit.
 *
 * @var string
 */
    const TRAP_RATE_LIMIT = 'rate_limit';

/**
 * Names the bot trap takes (Honeypot `names`), one at random per form shown:
 * plausible to a bot, and none that browsers autofill (name, email, phone,
 * address, company), so a person's browser never fills the trap.
 *
 * @var string[]
 */
    const BOT_TRAP_NAMES = ['website', 'homepage', 'url', 'web_address', 'site_url', 'blog', 'portfolio_url', 'link'];

/**
 * Check fields with the server as they change (`data-live-validate`).
 *
 * @var bool
 */
    protected $_liveValidate = false;

/**
 * Bot protection of this form: null (off), true, false or an array of
 * options.
 *
 * @var bool|array|null
 */
    protected $_botProtection;

/**
 * Why this form's submission is a bot ("filled", "missing", "token",
 * "too_fast"); null for a person, false before the check.
 *
 * @var string|null|false
 */
    protected $_botReason = false;

/**
 * Renders in progress (prepareRender() without finishRender()): the render
 * events fire only for the outermost.
 *
 * @var int
 */
    protected $_renderDepth = 0;

/**
 * Id of the submission's challenge (ProofOfWork salt) and the rate limit
 * bucket, spent when the submission is valid.
 *
 * @var array|null
 */
    protected $_botTicket = null;

/**
 * Whether the bot trap was already printed in this form (by render()).
 *
 * @var bool
 */
    protected $_botTrapRendered = false;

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
        static::_assertNoRemovedFormOptions($config);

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
            'confirmPageLeave' => null,
            'refererUrl' => null,
            'detectChanges' => false,
            'clear' => null,
            'disable' => null,
            'registryAlias' => null,
            'liveValidate' => false,
            'botProtection' => null,
            'attrs' => []
        ];

        $this->_className = $config['className'];
        $this->_registryAlias = $config['registryAlias'];
        $this->_form = $config['form'];
        $this->_data = $config['data'];
        $this->_request = Router::getRequest();
        $this->_submittedData = $config['submittedData'];
        $this->_confirmPageLeave = $config['confirmPageLeave'];
        $this->_liveValidate = (bool)$config['liveValidate'];
        $this->_botProtection = $config['botProtection'];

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
        if (method_exists($this, 'startup')) {
            // strtok: an anonymous class's name goes on after a NUL byte
            throw new \FormException(sprintf('%s::startup() is no longer called (removed in NataPHP 3.3): move its code to initialize().', strtok(static::class, "\0")));
        }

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
 * Throw on form options removed in 3.3, naming what to do instead.
 *
 * @param array $config Form configuration
 * @return void
 * @throws \FormException
 */
    protected static function _assertNoRemovedFormOptions(array $config) {
        $removed = [
            'flattenData' => 'the fields are always read under the form\'s name',
            'duplicate' => 'copy the record in the controller: $entity->unsetProperty(\'id\'); $entity->isNew(true);',
            'translate' => 'use the translate option of the elements',
            'elements' => 'add them in initialize()',
            'fieldsets' => 'group the fields in the template',
            'groups' => 'add them in initialize()',
            'buttons' => 'add them in initialize()',
        ];
        foreach ($removed as $option => $instead) {
            if (!empty($config[$option])) {
                throw new \FormException(sprintf('The option "%s" of a form was removed in NataPHP 3.3: %s.', $option, $instead));
            }
        }
    }

/**
 * Returns a list of all events that will fire in the model during it's lifecycle.
 * You can override this function to add you own listener callbacks
 *
 * @return array
 */
    public function implementedEvents() {
        return array(
            'Form.initialize' => 'initialize',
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
                    $this->_submittedData = $request->query($form);
                } else {
                    $this->_submittedData = $request->data($form);
                    if ($this->_submittedData) {
                        $request->data($this->_submittedData);
                        $request->data($form, null);
                    }
                }
            } elseif (isset($this->_submittedData[$form])) {
                $this->_submittedData = $this->_submittedData[$form];
            }
            return $this->_submittedData;
        }

        $this->_submittedData = $submittedData;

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
            throw new \InvalidArgumentException(sprintf('Form::add(\'%s\', [elements]) no longer adds a group (removed in NataPHP 3.3): use addGroup([\'group\' => \'%1$s\', \'elements\' => [...]]).', $name));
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
 * Removed in 3.2: fieldsets only arranged the page. Add the elements to the
 * form and group them in the template.
 *
 * @return never
 * @throws \FormException
 */
    public function addFieldset() {
        static::_fieldsetsRemoved();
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
 * Removed in 3.2, see addFieldset().
 *
 * @return never
 * @throws \FormException
 */
    public function fieldsets() {
        static::_fieldsetsRemoved();
    }

/**
 * @return never
 * @throws \FormException
 */
    protected static function _fieldsetsRemoved() {
        throw new \FormException('Form fieldsets were removed in NataPHP 3.2: add the elements to the form (elements()->loadAll()) and group them in the template (<fieldset>, {Form->fields names=…}).');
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
 * Render the form's fields, groups and buttons (not the <form>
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
            // Inside {Form->open}…{Form->close} the events already fired there
            $this->prepareRender();

            $html = $this->elements()->render();
            $html .= $this->groups()->render();
            $html .= $this->buttons()->render();
            $html .= $this->botTrap();

            $this->finishRender();
        } finally {
            Renderer::pop();
        }

        return $html;
    }

/**
 * Start of a render of this form: `Form.beforeRender` (the form's
 * beforeRender()), once, for the outermost render. {Form->open} calls it,
 * before it prints anything, and render() does; a render inside an opening
 * fires nothing.
 *
 * @return void
 */
    public function prepareRender(): void {
        if ($this->_renderDepth++ === 0) {
            $this->dispatchEvent('Form.beforeRender');
        }
    }

/**
 * End of a render of this form: `Form.afterRender` (the form's
 * afterRender()), once, for the outermost render. {Form->close} calls it,
 * after the last field, and render() does.
 *
 * @return void
 */
    public function finishRender(): void {
        if ($this->_renderDepth > 0 && --$this->_renderDepth === 0) {
            $this->dispatchEvent('Form.afterRender');
        }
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
 * @return boolean True if valid, false otherwise
 */
    public function isValid() {
        if ($this->validateField()) {
            return $this->_isValidField();
        }
        if ($this->_isValid === null) {
            $valid = true;
            if (!$this->submitted()) {
                return false;
            }

            // Caught in the bot trap: not valid, but without an error (a bot
            // shown an error retries and studies the trap); no field is
            // validated, so there is nothing to learn from the errors either
            if ($this->isTrapped()) {
                return $this->_isValid = false;
            }

            $this->dispatchEvent('Form.beforeValidation');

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
            if ($this->_isValid) {
                $this->_spendBotTicket();
            }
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
 * Get/set the bot protection: a trap field and a signed time (the same as
 * `Nata\Form\Honeypot`), printed with the form and checked by isValid(),
 * without session, cookie or third-party script.
 *
 * Off by default, and turned on form by form (only public forms get bots):
 * the form's `botProtection` option, or this method. A form used by visitors
 * and signed-in users alike is decided in the controller, which knows who is
 * signed in: `$form->botProtection(!$this->Auth->user())`.
 *
 * - `false`: off; `true`: on;
 * - an array: on, with options: `enabled` (true or false), `minSeconds`
 *   (default 3), `names` (default BOT_TRAP_NAMES), `label` (the trap's
 *   label, default "Website"), `tokenField` (default "_hp"), `secret`
 *   (default `Security.salt`) and `clock`.
 *
 * Configure 'Form.botProtection' holds the app's default options (an array,
 * merged under the form's), never the switch: it turns no form on.
 *
 * Three stronger layers, off by default, for the same array:
 *
 * - `replay` (true): each form shown has a signed id (`challengeField`,
 *   default "_bp") that a valid submission spends, so a bot cannot post the
 *   same form shown many times;
 * - `pow` (true for 16 bits, or the bits, 1-24): a proof of work. The
 *   browser solves the id's challenge, about 2^bits SHA-256, while the
 *   person fills the form in, and holds a submission until `minSeconds`
 *   have passed (so a person with a filled-in form is never too fast); a submission without the work is caught, so a
 *   browser without JavaScript is too. Implies `replay`. The trap prints
 *   `<script src="/nata/nata.pow.min.js">` (with `Asset.version`), which
 *   does the work, also for content swapped in later (htmx, AJAX); `script`
 *   false leaves it out, for a layout that loads it (or nata.form.min.js,
 *   which has it) itself;
 * - `rateLimit` (true for [5, 3600], or [hits, seconds]): valid submissions
 *   per IP and form in the window (`Nata\Cache\RateLimiter`).
 *
 * They keep what was spent in the cache configuration `cache` (default
 * "rate_limit"), which must exist and keep entries at least as long as the
 * rate limit window; a replay is refused while its id is in the cache. Only
 * a valid submission is spent, so a person who fixes an error and sends the
 * same form again is not caught.
 *
 * A submission caught in the trap is not valid, with no error and no field
 * validated. Answer it as if it had worked, so the bot does not retry nor
 * study the trap: check isTrapped() before isValid(), and tell the two apart
 * with a success message slightly different from the real one (only you
 * know the difference):
 *
 * ```php
 * if ($form->isTrapped()) {
 *     $this->Flash->success(__('Message sent.')); // nothing is saved
 *     return $this->redirect(['action' => 'contact']);
 * }
 * if ($form->isValid()) {
 *     // save, send…
 *     $this->Flash->success(__('Message sent!'));
 *     return $this->redirect(['action' => 'contact']);
 * }
 * ```
 *
 * A controller that does not check isTrapped() shows the bot the form again,
 * without an error.
 *
 * The trap is printed by {Form->close} (or render()), so a form with its own
 * `<form>` markup prints `{$form->botTrap()}` inside it.
 *
 * @param bool|array|null $botProtection Protection (null: get)
 * @return array|false|$this The options when on, false when off, or $this
 * @throws \FormException With the removed 'guests' or `sessionKey`
 */
    public function botProtection($botProtection = null) {
        if (func_num_args() > 0 && $botProtection !== null) {
            static::_assertNoBotGuests($botProtection);
            $this->_botProtection = $botProtection;
            $this->_botReason = false;
            return $this;
        }

        $setting = $this->_botProtection ?? false;
        static::_assertNoBotGuests($setting);
        $options = is_array($setting) ? $setting + ['enabled' => true] : ['enabled' => (bool)$setting];
        if ($options['enabled'] === false) {
            return false;
        }
        $defaults = Configure::read('Form.botProtection') ?? [];
        if (!is_array($defaults)) {
            throw new \InvalidArgumentException('Configure "Form.botProtection" holds default options (an array): the protection is turned on in each form (its "botProtection" option).');
        }
        static::_assertNoBotGuests($defaults);
        unset($defaults['enabled']);
        $options += $defaults + [
            'minSeconds' => 3,
            'names' => static::BOT_TRAP_NAMES,
            'label' => 'Website',
            'tokenField' => '_hp',
            'replay' => false,
            'pow' => false,
            'rateLimit' => false,
            'cache' => 'rate_limit',
            'challengeField' => '_bp',
            'script' => true,
        ];

        return (bool)$options['enabled'] ? $options : false;
    }

/**
 * The 'guests' protection and its `sessionKey` were removed in 3.6: a form is
 * either public or not, and the controller decides for one used by both.
 *
 * @param mixed $setting A form's setting or the app's default options
 * @return void
 * @throws \FormException
 */
    protected static function _assertNoBotGuests($setting): void {
        if ($setting === 'guests' || (is_array($setting) && (($setting['enabled'] ?? null) === 'guests' || array_key_exists('sessionKey', $setting)))) {
            throw new \FormException('The bot protection "guests" (and its "sessionKey") was removed in NataPHP 3.6: turn the protection on (true) in the public forms, or decide in the controller: $form->botProtection(!$this->Auth->user()).');
        }
    }

/**
 * The bot trap's markup, to print inside the `<form>`: once per form shown
 * ({Form->close} and render() print it; call it only for a form with its own
 * markup). Empty when the protection is off.
 *
 * @return string HTML
 */
    public function botTrap() {
        if ($this->_botTrapRendered) {
            return '';
        }
        $options = $this->botProtection();
        if ($options === false) {
            return '';
        }
        $this->_botTrapRendered = true;
        $html = $this->_honeypot($options)->html((string)$options['label'], 'form-' . $this->id() . '-hp', Renderer::theme()->class('botTrap'));
        $pow = $this->_proofOfWork($options);
        if ($pow) {
            $html .= '<input type="hidden" name="' . h((string)$options['challengeField']) . '" value="' . h($pow->challenge()) . '"'
                . ($pow->bits() > 0 ? ' data-nata-pow="' . $pow->bits() . '" data-nata-wait="' . (int)$options['minSeconds'] . '"' : '') . '>';
            if ($pow->bits() > 0 && $options['script']) {
                // The work is done by nata.pow.min.js (in nata.form.min.js too): a page
                // without the script would have every person caught
                $version = Configure::read('Asset.version');
                $html .= '<script src="' . h(Router::url('/nata/nata.pow.min.js') . ($version ? '?v=' . rawurlencode((string)$version) : '')) . '" defer></script>';
            }
        }
        return $html;
    }

/**
 * Whether the submission was caught in the bot trap: a filled or missing
 * trap, a missing or forged time, or one sent faster than `minSeconds`. False
 * when the protection is off or nothing was submitted. Such a submission is
 * not valid (isValid()), without an error: answer it with a success.
 *
 * @return bool
 */
    public function isTrapped() {
        if ($this->_botReason === false) {
            $options = $this->submitted() ? $this->botProtection() : false;
            if ($options === false) {
                return false;
            }
            $honeypot = $this->_honeypot($options);
            $this->_botReason = $honeypot->isBot($this->_rawData()) ? $honeypot->reason() : $this->_strongerTrap($options);
        }
        return $this->_botReason !== null;
    }

/**
 * The stronger layers (`pow`, `replay`, `rateLimit`): the reason they catch
 * the submission for, or null (and the ticket to spend when it is valid).
 *
 * @param array $options Options of botProtection()
 * @return string|null
 */
    protected function _strongerTrap(array $options) {
        $ticket = [];
        $pow = $this->_proofOfWork($options);
        if ($pow) {
            $id = $pow->verify($this->_rawData()[$options['challengeField']] ?? null);
            if ($id === null) {
                return $pow->reason();
            }
            if (Cache::read('form_bp_' . $id, $this->_botCache($options)) !== null) {
                return static::TRAP_REPLAY;
            }
            $ticket['id'] = $id;
        }
        $limit = $this->_rateLimit($options);
        if ($limit) {
            [$hits, $seconds] = $limit;
            $bucket = 'form_' . md5(($this->id() ?: static::class) . '|' . ($this->_request ? (string)$this->_request->clientIp() : ''));
            $limiter = new RateLimiter($this->_botCache($options), $options['clock'] ?? null);
            if ($limiter->remaining($bucket, $hits, $seconds) === 0) {
                return static::TRAP_RATE_LIMIT;
            }
            $ticket['limit'] = [$limiter, $bucket, $hits, $seconds];
        }
        $this->_botTicket = $ticket + ['cache' => $options['cache']];
        return null;
    }

/**
 * Spend a valid submission's ticket: its id cannot be posted again, and it
 * counts for the rate limit.
 *
 * @return void
 */
    protected function _spendBotTicket() {
        $ticket = $this->_botTicket;
        $this->_botTicket = null;
        if (!$ticket) {
            return;
        }
        if (isset($ticket['id'])) {
            Cache::write('form_bp_' . $ticket['id'], 1, $ticket['cache']);
        }
        if (isset($ticket['limit'])) {
            [$limiter, $bucket, $hits, $seconds] = $ticket['limit'];
            $limiter->hit($bucket, $hits, $seconds);
        }
    }

/**
 * The ProofOfWork of the options (0 bits for `replay` alone), or null when
 * neither `pow` nor `replay` is on.
 *
 * @param array $options Options of botProtection()
 * @return \Nata\Form\ProofOfWork|null
 */
    protected function _proofOfWork(array $options) {
        $bits = $options['pow'] === true ? 16 : (int)$options['pow'];
        if ($bits <= 0 && !$options['replay']) {
            return null;
        }
        return new ProofOfWork(['bits' => max(0, $bits)] + array_intersect_key($options, ['secret' => true]));
    }

/**
 * The rate limit of the options, [hits, seconds], or null.
 *
 * @param array $options Options of botProtection()
 * @return array|null
 */
    protected function _rateLimit(array $options) {
        $limit = $options['rateLimit'];
        if ($limit === true) {
            return [5, 3600];
        }
        if (is_array($limit) && count($limit) === 2) {
            return [max(1, (int)reset($limit)), max(1, (int)end($limit))];
        }
        return null;
    }

/**
 * The cache configuration of the stronger layers, which must exist.
 *
 * @param array $options Options of botProtection()
 * @return string
 * @throws \RuntimeException When it is not configured
 */
    protected function _botCache(array $options) {
        $cache = (string)$options['cache'];
        if (Cache::settings($cache) === null) {
            throw new \RuntimeException(sprintf('Form bot protection: the cache "%s" is not configured (needed by replay, pow and rateLimit).', $cache));
        }
        return $cache;
    }

/**
 * Why isTrapped() said yes: "filled", "missing" (the trap field was not sent),
 * "token" (no time or id, or a forged one), "too_fast", "pow" (no proof of
 * work, or a wrong one), "replay" (a form shown already sent) or
 * "rate_limit"; null otherwise.
 *
 * @return string|null
 */
    public function trapReason() {
        return $this->isTrapped() ? $this->_botReason : null;
    }

/**
 * Signals of a script in the request, to log or to weigh with other checks
 * (a rate limit, for example). They never make a submission a bot by
 * themselves: privacy tools and old browsers send requests like these too.
 *
 * - "no_user_agent", "http_library" (curl, python-requests, Go…);
 * - "no_accept_language";
 * - "no_sec_fetch": no `Sec-Fetch-Mode` header (every current browser sends
 *   it).
 *
 * @return string[]
 */
    public function botSignals() {
        $request = $this->_request;
        if (!$request) {
            return [];
        }
        $signals = [];
        $userAgent = trim((string)$request->header('User-Agent'));
        if ($userAgent === '') {
            $signals[] = 'no_user_agent';
        } elseif (preg_match('#\b(curl|wget|python-requests|python-urllib|aiohttp|httpx|go-http-client|okhttp|java/|apache-httpclient|libwww-perl|lwp::|php/|guzzlehttp|axios|node-fetch|undici|scrapy|postmanruntime|httpie)\b#i', $userAgent)) {
            $signals[] = 'http_library';
        }
        if (trim((string)$request->header('Accept-Language')) === '') {
            $signals[] = 'no_accept_language';
        }
        if (trim((string)$request->header('Sec-Fetch-Mode')) === '') {
            $signals[] = 'no_sec_fetch';
        }
        return $signals;
    }

/**
 * The Honeypot of the protection's options.
 *
 * @param array $options Options of botProtection()
 * @return \Nata\Form\Honeypot
 */
    protected function _honeypot(array $options) {
        return new Honeypot([
            'names' => $options['names'],
            'exclude' => $this->_postedNames(),
            'tokenField' => $options['tokenField'],
            'minSeconds' => $options['minSeconds'],
            'requireField' => true,
        ] + array_intersect_key($options, ['secret' => true, 'clock' => true]));
    }

/**
 * Top-level names the form posts, which the bot trap must not take: the
 * form's name when it has one (its fields go inside it), otherwise the names
 * of its elements, groups and buttons (`address.city` posts `address`).
 *
 * @return string[]
 */
    protected function _postedNames() {
        if ((string)$this->_form !== '') {
            return [(string)$this->_form];
        }
        $names = [];
        foreach ([$this->elements(), $this->groups(), $this->buttons()] as $collection) {
            foreach ($collection->loaded() as $name) {
                $names[] = preg_split('/[.\[]/', (string)$name, 2)[0];
            }
        }
        return array_values(array_unique($names));
    }

/**
 * The raw request data (the trap and the time are outside the form's name).
 *
 * @return array
 */
    protected function _rawData() {
        $request = $this->_request;
        if (!$request) {
            return [];
        }
        return (array)($request->is('get') ? $request->query() : $request->data());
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
            if ($parts && $parts[0] === $this->_form) {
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
 * Element at a path: of the form, or of a group row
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

        if (count($parts) >= 3 && ctype_digit((string)$parts[1]) && $this->groups()->has($parts[0])) {
            $row = $this->groups()->get($parts[0])->rows((int)$parts[1]);
            $field = implode('.', array_slice($parts, 2));
            if ($row !== null && $row->elements()->has($field)) {
                return $row->elements()->get($field);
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
        // The names a field is known by: `email`, a group row's as
        // `items.2.qty` or `form[items][2][qty]`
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
 * Whether the form or any of its elements has an error now.
 *
 * @return bool
 */
    protected function _hasErrors() {
        return $this->_error !== null || $this->_hasElementErrors();
    }

/**
 * Whether an element has an error now: the form's own or a group row's.
 *
 * @return bool
 */
    protected function _hasElementErrors() {
        $containers = [$this];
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
 * Before render: when {Form->open} (or render()) starts, before anything is
 * printed. The last moment to change the elements for this render.
 *
 * @param \Nata\Event\Event $event Event instance
 * @return \Nata\Event\Event
 */
    public function beforeRender($event) {}

/**
 * After render: when {Form->close} (or render()) ends, after the last field.
 *
 * @param \Nata\Event\Event $event Event instance
 * @return \Nata\Event\Event
 */
    public function afterRender($event) {}

}
