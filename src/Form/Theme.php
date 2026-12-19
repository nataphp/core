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
use Nata\Core\App;
use Nata\Core\Configure;

/**
 * Form theme: the classes of each control and the templates around them.
 *
 * A theme is configured under `Form.themes.<name>`:
 *
 * ```
 * Configure::write('Form.themes.junta', [
 *     'extends' => 'nata',
 *     'plugin' => 'Site',   // its templates also in the plugin's templates/Form/junta/
 *     'classes' => ['input' => 'field', 'select' => 'field field-select'],
 *     'labelable' => ['upload' => false],
 * ]);
 * ```
 *
 * The core themes ('nata', 'daisyui') are defined below; the configuration of
 * an app is merged over them, key by key.
 *
 * A class key with a dot ('input.color') falls back to the part before the dot
 * ('input'), in the same theme before the theme it extends.
 */
class Theme {

/**
 * Name of the theme used when none is configured.
 *
 * @var string
 */
    public const DEFAULT = 'nata';

/**
 * Themes of the core.
 *
 * @var array<string, array>
 */
    protected static $_core = [
        'nata' => [
            'extends' => null,
            'classes' => [
                'field' => 'w-full mb-5',
                'head' => 'mb-1.5',
                'label' => 'block text-sm font-medium text-gray-700',
                'invalidLabel' => 'text-red-500',
                'botTrap' => '',
                'tooltip.button' => 'text-gray-400 hover:text-gray-600',
                'tooltip.bubble' => '',
                'required' => 'text-red-500 ml-0.5',
                'optional' => '',
                'description' => 'mt-1 text-xs text-gray-500',
                'counter' => 'block mt-1 text-xs text-gray-500 text-right tabular-nums',
                'counter.limit' => 'text-red-500',
                'error' => '',
                'input' => 'w-full px-3 py-2.5 text-sm bg-white text-gray-900 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 relative focus:z-10 transition placeholder:text-gray-400 disabled:opacity-50 disabled:bg-gray-50 disabled:cursor-not-allowed',
                'input.color' => 'w-36 px-3 py-2.5 text-sm font-mono bg-white text-gray-900 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 relative focus:z-10 transition placeholder:text-gray-400 disabled:opacity-50 disabled:bg-gray-50 disabled:cursor-not-allowed',
                'input.range' => 'w-full h-2 bg-gray-200 rounded-full appearance-none cursor-pointer accent-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20 disabled:opacity-50 disabled:cursor-not-allowed',
                'textarea' => 'w-full px-3 py-2.5 text-sm bg-white text-gray-900 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition resize-y placeholder:text-gray-400 disabled:opacity-50 disabled:bg-gray-50 disabled:cursor-not-allowed',
                'select' => 'w-full px-3 py-2.5 text-sm bg-white text-gray-900 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition appearance-none cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed',
                'checkbox' => 'w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500/20 cursor-pointer transition shrink-0',
                'radio' => 'w-4 h-4 border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500/20 cursor-pointer shrink-0',
                'toggle' => "relative shrink-0 w-10 h-6 appearance-none rounded-full bg-gray-300 cursor-pointer transition-colors checked:bg-blue-600 before:content-[''] before:absolute before:top-0.5 before:left-0.5 before:w-5 before:h-5 before:rounded-full before:bg-white before:shadow before:transition-transform checked:before:translate-x-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 disabled:opacity-50 disabled:cursor-not-allowed",
                'segmented' => 'inline-flex flex-wrap gap-0.5 p-0.5 rounded-lg border border-gray-300 bg-gray-50',
                'segmented.option' => 'px-3 py-1.5 text-sm text-gray-700 rounded-md cursor-pointer select-none transition hover:bg-white has-[:checked]:bg-white has-[:checked]:text-gray-900 has-[:checked]:font-medium has-[:checked]:shadow-sm has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-blue-500/30 has-[:disabled]:opacity-50 has-[:disabled]:cursor-not-allowed',
                'segmented.input' => 'sr-only',
                'choices' => '',
                'choice' => 'flex items-center gap-3 py-2 cursor-pointer',
                'choice.inline' => 'inline-flex mr-4',
                'choice.disabled' => 'opacity-50 cursor-not-allowed',
                'choice.label' => 'text-sm text-gray-700',
                'choice.text' => 'flex flex-col gap-0.5 min-w-0',
                'choice.title' => 'text-sm font-medium text-gray-900',
                'choice.description' => 'text-xs text-gray-500',
                'choice.icon' => 'w-8 h-8 object-cover rounded shrink-0',
                'group' => 'flex w-full [&>*]:rounded-none [&>:first-child]:rounded-l-lg [&>:last-child]:rounded-r-lg [&>*:not(:first-child)]:-ml-px',
                'grouped' => 'flex-1 min-w-0',
                'addon' => 'shrink-0 inline-flex items-center px-3 py-2.5 text-sm text-gray-500 bg-gray-100 border border-gray-300',
                'addon.button' => 'shrink-0 inline-flex items-center gap-1 px-3 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition cursor-pointer',
                'invalid' => 'border-red-500',
                'static' => 'text-sm text-gray-900',
                'empty' => 'text-sm text-gray-500 italic',
                'password.group' => 'relative',
                'password.toggle' => 'absolute right-3 top-1/2 -translate-y-1/2 p-1.5 text-gray-400 hover:text-gray-600 transition cursor-pointer z-20',
                'search.button' => 'shrink-0 inline-flex items-center px-4 py-2.5 text-sm font-medium text-white bg-blue-600 border border-blue-600 hover:bg-blue-700 transition cursor-pointer',
                'button' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition cursor-pointer',
                'button.submit' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium text-white bg-blue-600 border border-blue-600 rounded-lg hover:bg-blue-700 transition cursor-pointer',
                'button.link' => 'text-sm font-medium text-blue-600 hover:underline',
                'button.block' => 'w-full',
                'row' => 'grid grid-cols-1 gap-4',
            ],
            'labelable' => [],
            'constraints' => [],
        ],
        'daisyui' => [
            'extends' => null,
            'classes' => [
                'field' => 'w-full mb-4',
                'head' => '',
                'label' => 'label',
                'invalidLabel' => '',
                'botTrap' => '',
                'tooltip.button' => 'text-base-content/60 hover:text-base-content',
                'tooltip.bubble' => '',
                'required' => 'text-error',
                'optional' => '',
                'description' => 'text-sm text-base-content/70 mt-1',
                'counter' => 'block text-xs text-base-content/60 text-right mt-1 tabular-nums',
                'counter.limit' => 'text-error',
                'error' => '',
                'input' => 'input input-bordered w-full',
                'input.color' => 'input input-bordered w-36 font-mono',
                'input.range' => 'range range-primary',
                'textarea' => 'textarea textarea-bordered w-full',
                'select' => 'select select-bordered w-full',
                'checkbox' => 'checkbox checkbox-primary',
                'radio' => 'radio radio-primary',
                'toggle' => 'toggle toggle-primary',
                'segmented' => 'join',
                'segmented.option' => 'join-item btn btn-sm has-[:checked]:bg-primary has-[:checked]:text-primary-content has-[:checked]:border-primary has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-primary has-[:disabled]:opacity-50',
                'segmented.input' => 'sr-only',
                'choices' => '',
                'choice' => 'label cursor-pointer justify-start gap-3 py-2',
                'choice.inline' => 'inline-flex mr-4',
                'choice.disabled' => 'opacity-50',
                'choice.label' => 'label-text',
                'choice.text' => 'flex flex-col',
                'choice.title' => 'font-medium',
                'choice.description' => 'text-sm text-base-content/70',
                'choice.icon' => 'max-w-8 h-auto',
                'group' => 'join w-full',
                'grouped' => 'join-item',
                'addon' => 'btn join-item no-animation bg-base-200 border-base-300',
                'addon.button' => 'btn btn-outline join-item',
                'invalid' => '',
                'invalid.input' => 'input-error',
                'invalid.textarea' => 'textarea-error',
                'invalid.select' => 'select-error',
                'static' => 'text-base-content',
                'empty' => 'text-base-content/70 text-sm italic',
                'password.group' => 'relative',
                'password.toggle' => 'btn btn-ghost btn-sm absolute right-2 top-1/2 -translate-y-1/2 z-20',
                'search.button' => 'btn btn-primary join-item',
                'button' => 'btn',
                'button.submit' => 'btn btn-primary',
                'button.link' => 'btn btn-link',
                'button.block' => 'btn-block',
                'row' => 'grid grid-cols-1 gap-4',
            ],
            'labelable' => [],
            'constraints' => [],
        ],
    ];

/**
 * Loaded themes.
 *
 * @var array<string, Theme>
 */
    protected static $_instances = [];

/**
 * Name.
 *
 * @var string
 */
    protected $_name;

/**
 * Theme it extends.
 *
 * @var Theme|null
 */
    protected $_parent;

/**
 * Class map.
 *
 * @var array<string, string>
 */
    protected $_classes;

/**
 * Widgets that are (not) labelable, by name.
 *
 * @var array<string, bool>
 */
    protected $_labelable;

/**
 * Generated constraint attributes the theme leaves out (name => false).
 *
 * @var array<string, bool>
 */
    protected $_constraints;

/**
 * How lists of options are named ('role', 'fieldset'), null: as the parent.
 *
 * @var string|null
 */
    protected $_groups;

/**
 * Character counter of fields with only a maximum length; null: as the parent.
 *
 * @var bool|null
 */
    protected $_counter;

/**
 * Date and time fields with the JavaScript picker; null: as the parent.
 *
 * @var bool|null
 */
    protected $_datePicker;

/**
 * Cue of the fields that are not required: true ("(optional)",
 * translated), a text, false (none); null: as the theme it extends.
 *
 * @var string|bool|null
 */
    protected $_optionalCue;

/**
 * Plugin whose `templates/Form/<theme>/` has templates of this theme.
 *
 * @var string|null
 */
    protected $_plugin;
/**
 * Automatic sentences of the length rules; null: as the parent.
 *
 * @var bool|null
 */
    protected $_lengthHint;

/**
 * Resolved classes (cache of class()).
 *
 * @var array<string, string>
 */
    protected $_resolved = [];

/**
 * Resolved templates (cache of template()).
 *
 * @var array<string, string|false>
 */
    protected $_templates = [];

/**
 * Get a theme.
 *
 * @param string|null $name Theme name; null: `Form.theme`, or 'nata'
 * @return static
 */
    public static function get(?string $name = null): Theme {
        if ($name === null || $name === '') {
            $name = static::defaultName();
        }
        if (!isset(static::$_instances[$name])) {
            static::$_instances[$name] = new static($name, []);
        }
        return static::$_instances[$name];
    }

/**
 * Name of the app's theme (`Form.theme`).
 *
 * @return string
 */
    public static function defaultName(): string {
        $name = Configure::read('Form.theme');
        return is_string($name) && $name !== '' ? $name : static::DEFAULT;
    }

/**
 * Forget the loaded themes (after changing their configuration).
 *
 * @return void
 */
    public static function reset(): void {
        static::$_instances = [];
    }

/**
 * Constructor.
 *
 * @param string $name Theme name
 * @param array $chain Names already in the chain (against loops)
 */
    public function __construct(string $name, array $chain = []) {
        if (in_array($name, $chain, true)) {
            throw new FormException(sprintf('Form theme "%s" extends itself (%s).', $name, implode(' > ', array_merge($chain, [$name]))));
        }

        $core = static::$_core[$name] ?? null;
        $config = Configure::read('Form.themes.' . $name);
        $config = is_array($config) ? $config : [];

        $this->_name = $name;
        $this->_classes = (array)($config['classes'] ?? []) + (array)($core['classes'] ?? []);
        $this->_labelable = (array)($config['labelable'] ?? []) + (array)($core['labelable'] ?? []);
        $this->_constraints = (array)($config['constraints'] ?? []) + (array)($core['constraints'] ?? []);
        $this->_groups = $config['groups'] ?? $core['groups'] ?? null;
        $counter = $config['counter'] ?? $core['counter'] ?? null;
        $this->_counter = $counter === null ? null : (bool)$counter;
        $datePicker = $config['datePicker'] ?? $core['datePicker'] ?? null;
        $this->_datePicker = $datePicker === null ? null : (bool)$datePicker;
        $lengthHint = $config['lengthHint'] ?? $core['lengthHint'] ?? null;
        $this->_lengthHint = $lengthHint === null ? null : (bool)$lengthHint;
        $this->_optionalCue = $config['optionalCue'] ?? $core['optionalCue'] ?? null;
        $this->_plugin = isset($config['plugin']) && $config['plugin'] !== '' ? (string)$config['plugin'] : null;

        // A theme of the app extends 'nata' unless it says otherwise; a core
        // theme extends nothing
        if (array_key_exists('extends', $config)) {
            $extends = $config['extends'];
        } else {
            $extends = $core !== null ? $core['extends'] : static::DEFAULT;
        }

        if ($extends) {
            $chain[] = $name;
            $this->_parent = new static($extends, $chain);
        }
    }

/**
 * Name.
 *
 * @return string
 */
    public function name(): string {
        return $this->_name;
    }

/**
 * Theme it extends.
 *
 * @return Theme|null
 */
    public function parent(): ?Theme {
        return $this->_parent;
    }

/**
 * Classes of a key ('input', 'input.color', 'button.submit'…).
 *
 * @param string $key Class key
 * @return string Classes, '' when the theme has none
 */
    public function class(string $key): string {
        if (!isset($this->_resolved[$key])) {
            $this->_resolved[$key] = $this->_class($key);
        }
        return $this->_resolved[$key];
    }

/**
 * Look up a class key in this theme, then in the theme it extends.
 *
 * @param string $key Class key
 * @return string
 */
    protected function _class(string $key): string {
        $keys = [$key];
        while (($pos = strrpos($key, '.')) !== false) {
            $key = substr($key, 0, $pos);
            $keys[] = $key;
        }

        for ($theme = $this; $theme !== null; $theme = $theme->_parent) {
            foreach ($keys as $candidate) {
                if (array_key_exists($candidate, $theme->_classes)) {
                    return trim((string)$theme->_classes[$candidate]);
                }
            }
        }

        return '';
    }

/**
 * Whether a widget of the theme is a form control a `<label for>` can name.
 *
 * @param string $widget Widget name
 * @return bool|null Null when the theme does not say
 */
    public function labelable(string $widget): ?bool {
        for ($theme = $this; $theme !== null; $theme = $theme->_parent) {
            if (array_key_exists($widget, $theme->_labelable)) {
                return (bool)$theme->_labelable[$widget];
            }
        }
        return null;
    }

/**
 * How a list of checkboxes or radios is named: 'role' (a `span` label and
 * `role="group"` with `aria-labelledby` on the list) or 'fieldset' (the field
 * template wraps the list in a `<fieldset>` and the label is its `<legend>`).
 *
 * @return string
 */
    public function groups(): string {
        for ($theme = $this; $theme !== null; $theme = $theme->_parent) {
            if ($theme->_groups !== null) {
                return $theme->_groups;
            }
        }
        return 'role';
    }

/**
 * Cue of the fields that are not required: a text, true ("(optional)",
 * translated when shown) or false (none, the default).
 *
 * @return string|bool
 */
    public function optionalCue() {
        for ($theme = $this; $theme !== null; $theme = $theme->_parent) {
            if ($theme->_optionalCue !== null) {
                return $theme->_optionalCue;
            }
        }
        return false;
    }

/**
 * Whether date, datetime and time fields use the JavaScript picker
 * (flatpickr). Off: `'datePicker' => false` in the theme, and they are the
 * browser's own inputs (`type="date"`, `"time"`, `"datetime-local"`): the
 * phone's pickers, the keyboard and screen readers, no JavaScript. An
 * element's `datePicker` option wins.
 *
 * @return bool
 */
    public function datePicker(): bool {
        for ($theme = $this; $theme !== null; $theme = $theme->_parent) {
            if ($theme->_datePicker !== null) {
                return $theme->_datePicker;
            }
        }
        return true;
    }

/**
 * Whether the fields get the automatic sentences of their length rules
 * ("Maximum length of 100 characters", "Minimum length of 3 characters"…).
 * Off: `'lengthHint' => false` in the theme; a description of the element
 * or of the render, and the counter, are not touched.
 *
 * @return bool
 */
    public function lengthHint(): bool {
        for ($theme = $this; $theme !== null; $theme = $theme->_parent) {
            if ($theme->_lengthHint !== null) {
                return $theme->_lengthHint;
            }
        }
        return true;
    }

/**
 * Whether a field with only a maximum length shows a character counter
 * (`37/100`) instead of a sentence. Off: `'counter' => false` in the theme.
 *
 * @return bool
 */
    public function counter(): bool {
        for ($theme = $this; $theme !== null; $theme = $theme->_parent) {
            if ($theme->_counter !== null) {
                return $theme->_counter;
            }
        }
        return true;
    }

/**
 * Whether the core generates a constraint attribute ('maxlength', 'pattern'…).
 *
 * @param string $attribute Attribute name
 * @return bool
 */
    public function constraint(string $attribute): bool {
        for ($theme = $this; $theme !== null; $theme = $theme->_parent) {
            if (array_key_exists($attribute, $theme->_constraints)) {
                return (bool)$theme->_constraints[$attribute];
            }
        }
        return true;
    }

/**
 * Absolute path of a template of the theme ('field', 'horizontal',
 * 'widget/upload'…): the app's folder first, then the core's, then the theme
 * it extends.
 *
 * @param string $name Template name, without extension
 * @return string|null Path, null when no theme of the chain has it
 */
    public function template(string $name): ?string {
        if (!array_key_exists($name, $this->_templates)) {
            $this->_templates[$name] = $this->_template($name) ?? false;
        }
        return $this->_templates[$name] ?: null;
    }

/**
 * Find a template file.
 *
 * @param string $name Template name
 * @return string|null
 */
    protected function _template(string $name): ?string {
        $file = str_replace('/', DS, $name) . '.tpl';
        for ($theme = $this; $theme !== null; $theme = $theme->_parent) {
            foreach ($theme->_folders() as $folder) {
                if (is_file($folder . $file)) {
                    return $folder . $file;
                }
            }
        }
        return null;
    }

/**
 * Folders of this theme's templates (not of the theme it extends).
 *
 * @return array<int, string>
 */
    protected function _folders(): array {
        $folders = [];
        $relative = 'Form' . DS . $this->_name . DS;
        // The app first, so it can replace a plugin's template, then the plugin
        if (defined('ROOT')) {
            $folders[] = App::path('Template') . $relative;
        }
        if ($this->_plugin !== null) {
            $folders[] = App::path('Template', $this->_plugin) . $relative;
        }
        $folders[] = App::core('Template') . $relative;
        return array_values(array_unique($folders));
    }

}
