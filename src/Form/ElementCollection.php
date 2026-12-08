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

use Nata\Utility\Hash;
use Nata\Form\BaseCollection;
use Nata\Form\Element;
use Nata\Form\Label;
use Nata\Form\Exception\ElementConfigurationException;

/**
 * Holds the form's collection of elements.
 */
class ElementCollection extends BaseCollection {

/**
 * Element type to name map.
 *
 * @var array
 */
    protected $_typeMap = [];

/**
 * Map of elements per row.
 *
 * @var array
 */
    protected $_rowMap = [];

/**
 * Element's default config.
 *
 * @var array
 */
    protected $_defaultConfig = [
        'className' => null,
        'dataManager' => null,
        'name' => null,
        'data' => null,
        'row' => null,
        'type' => null,
        'translate' => null
    ];


/**
 * Load element instance.
 *
 * @param string|array $name Element name of array of config
 * @param array $config Element configuration
 * @return \Nata\Form\Element
 */
    public function load($name, array $config = []) {
        $config += parent::_defaultConfig();

        if (is_array($name)) {
            $config = $name + $config;
            $name = $config['name'];
        } elseif (!$config['name']) {
            $config['name'] = $name;
        }

        $config = Hash::expand($this->_dottedLabel($config));
        $config = $this->_compatibility($config);

        if (!$config['className'] && !$config['element']) {
            throw new ElementConfigurationException(sprintf(
                'Missing "className" or "element" parameter in configuration for name "%s"',
                $config['name']
            ), $config);
        }

        $config['className'] = $this->_resolveClassName(($config['className'] ? $config['className'] : $config['element']), 'Element');

        if (!$config['name']) {
            throw new ElementConfigurationException(sprintf(
                'Empty element "name" parameter for %s.',
                $config['className']
            ));
        }

        $config['dataManager'] = $this->_dataManager;
        if (!$config['data']) {
            $config['data'] = $this->_dataManager->translate($config['translate'])->value($config['name'], $config['data']);
        }
        if ($config['translate'] === null) {
            $config['translate'] = $this->_dataManager->model()->isTranslatable($config['name']);
        }

        if ($config['translate'] !== null) {
            $config['data']->translate($config['translate']);
        }

        $config += [
            'disabled' => $this->_form->disable()
        ];

        $this->_setMap($config);

        $element = new $config['className']($this->_form, $config, $this->_container);
        return $this->_loaded[$config['name']] = $element;
    }

/**
 * Map element.
 *
 * @return array
 */
    public function _setMap($config) {
        $this->_typeMap[$config['element']][] = $config['name'];
        if (!$config['row'] && $config['element'] !== 'hidden') {
            $config['row'] = count($this->_rowMap) + 1;
        }
        $this->_rowMap[$config['row']][] = $config['name'];
    }

/**
 * Set element instance.
 *
 * @return array
 */
    public function set(Element $element) {
        $this->_setMap([
            'element' => $element->element(),
            'name' => $element->name(),
            'row' => null
        ]);
        $this->_set($element->name(), $element);
    }

/**
 * A `label` given as a text (or false, a Closure) next to `label.*` keys is
 * `label.text`: `'label' => 'Name', 'label.suffix' => '(optional)'` keeps
 * both, in any order (expanded as they are, the last one replaced the
 * other). A `label.*` key wins over the same key in a `label` array.
 *
 * @param array $config Element configuration, not expanded
 * @return array
 * @throws \Nata\Form\Exception\ElementConfigurationException A Label object
 *   with `label.*` keys
 */
    private function _dottedLabel(array $config): array {
        if (!array_key_exists('label', $config)) {
            return $config;
        }
        $dotted = false;
        foreach (array_keys($config) as $key) {
            if (is_string($key) && strncmp($key, 'label.', 6) === 0) {
                $dotted = true;
                break;
            }
        }
        if (!$dotted) {
            return $config;
        }

        $label = $config['label'];
        if ($label instanceof Label) {
            throw new ElementConfigurationException(sprintf(
                'Element "%s": set the options of a Label object on the object, not as "label.*" keys.',
                $config['name'] ?? ''
            ), $config);
        }
        unset($config['label']);
        if (is_array($label)) {
            foreach ($label as $key => $value) {
                $config += ['label.' . $key => $value];
            }
        } elseif ($label !== null) {
            $config += ['label.text' => $label];
        }
        return $config;
    }

/**
 * For compatibility with older convention.
 *
 * @param array $config Element configuration.
 * @return array
 */
    private function _compatibility($config) {
        if ($config['type']) {
            $config['element'] = $config['type'];
        }
        if (isset($config['valid'])) {
            $config['validation'] = $config['valid'];
        }
        if (!empty($config['config'])) {
            $config = array_merge($config, $config['config']);
        }
        if (!empty($config['rules'])) {
            $config = array_merge($config, $config['rules']);
        }
        return $config;
    }

/**
 * Get complete list of element names mapped by type.
 *
 * @param string $type Valid type of element.
 * @return array
 */
    public function typeMap($type = null) {
        if ($type === null) {
            return $this->_typeMap;
        }
        return isset($this->_typeMap[$type]) ? $this->_typeMap[$type] : null;
    }

/**
 * Get map of elements per row.
 *
 * @return array
 */
    public function rowMap() {
        return $this->_rowMap;
    }

/**
 * Unload instance(s).
 *
 * @param string|array $names Instances alias
 * @return $this
 */
    public function unload($names) {
        if (!is_array($names)) {
            $names = array($names);
        }
        foreach ($names as $name) {
            if ($this->has($name)) {
                unset($this->_loaded[$name]);
                foreach ($this->_typeMap as $type => $list) {
                    $key = array_search($name, $list);
                    if ($key !== false) {
                        unset($this->_typeMap[$type][$key]);
                    }
                }
                foreach ($this->_rowMap as $row => $list) {
                    $key = array_search($name, $list);
                    if ($key !== false) {
                        unset($this->_rowMap[$row][$key]);
                    }
                }
            }
        }
        return $this;
    }

/**
 * @deprecated Use unload() instead
 */
    public function remove($names) {
        return $this->unload($names);
    }

/**
 * Clear all loaded instances.
 *
 * @return $this
 */
    public function clear() {
        $this->_typeMap = $this->_rowMap = $this->_loaded = array();
        return $this;
    }

/**
 * Render loaded elements, by rows.
 *
 * @param array $options Render options of every field
 * @param array $skip Names to leave out (already rendered)
 * @return string
 */
    public function render(array $options = [], array $skip = []) {
        $skip = array_flip($skip);
        $html = '';
        $theme = Renderer::theme();
        $rowTemplate = null;

        foreach ($this->_rowMap as $names) {
            $fields = [];
            foreach ($names as $name) {
                if (isset($skip[$name])) {
                    continue;
                }
                $element = $this->get($name);
                if ($element === null) {
                    continue;
                }
                $field = $element->render($options);
                if ($field === '' || $field === null) {
                    continue;
                }
                // A hidden field is not part of the row's layout
                if (Renderer::widgetName($element, $options) === 'hidden') {
                    $html .= $field;
                    continue;
                }
                $fields[] = $field;
            }

            if (count($fields) < 2) {
                $html .= implode('', $fields);
                continue;
            }

            $rowTemplate = $rowTemplate ?? $theme->template('row');
            $html .= $rowTemplate === null ? implode('', $fields) : Renderer::fetch($rowTemplate, [
                'fields' => $fields,
                'count' => count($fields),
                'class' => $theme->class('row'),
                'collection' => $this,
                'elements' => $names,
            ]);
        }

        return $html;
    }

}
