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

namespace Nata\Form\Element;

use Nata\Event\Event;
use Nata\Form\OptionRegistry;
use Nata\Utility\Validation;

/**
 * Phone element.
 */
class Phone extends Input {

/**
 * List of prefixes
 *
 * @var Element
 */
    protected $_prefix;


/**
 * Pseudo-constructor.
 *
 * @return void
 */
    public function initialize($config) {
        $config += [
            'prefix' => null
        ];

        if ($config['prefix'] !== null) {
            $this->prefix($config['prefix']);
        }

        parent::initialize($config);
    }

/**
 * Get/set phone's prefixes.
 *
 * @param OptionRegistry|array $prefixes
 * @return \Nata\Form\OptionRegistry
 */
    public function prefix(?array $prefix = null) {
        if (func_num_args() === 0) {
            return $this->_prefix;
        }

        $id = $this->id();
        $custom = array_pop($id);

        $prefix += [
            'name' => $custom . '_prefix',
            'options' => []
        ];

        if (!($prefix['options'] instanceof OptionRegistry)) {
            $options = $prefix['options'];
            $prefix['options'] = new OptionRegistry($this);
            $prefix['options']->loadAll($options);
            $prefix['options']->select($this->_dataManager->model()->get($prefix['name']));
        }

        $container = $this->_form;
        if ($this->_groupRow) {
            $container = $this->_groupRow;
        }

        $this->_prefix = $container->elements()->load([
            'dataManager' => $this->_dataManager->get('mobile_phone_country.id', ''),
            'type' => 'select',
            'data' => $this->_dataManager->value($prefix['name'], $prefix['value']),
            'enableChosen' => true,
            'required' => $this->required(),
            'empty' => function () {
                return $this->isEmpty();
            },
            'render' => false
        ] + $prefix);

        if (!$this->_prefix->attrs()->name()) {
            $this->_prefix->attrs()->name($this->_prefix->id());
        }

        $this->_prefix->attrs()->addClass('form-control-phone-prefixes');

        return $this;
    }

/**
 * Validation: a phone number (without the spaces the parse took out).
 *
 * @param mixed $value Value (parsed)
 * @return string|null The error, or null when valid
 */
    protected function _validate($value): ?string {
        $valid = $this->_match ? Validation::phone($value, $this->_match) : Validation::numeric($value);
        return $valid ? null : __('Must be a valid phone number.');
    }

/**
 * Parse: without spaces ("912 345 678" is 912345678).
 *
 * @param mixed $value Submitted value
 * @return mixed
 */
    protected function _parseValue($value) {
        if (is_array($value)) {
            return array_map(fn($item) => $this->_parseValue($item), $value);
        }
        return is_string($value) ? str_replace(' ', '', $value) : $value;
    }

/**
 * Before render.
 *
 * @param \Nata\Event\Event $event Event instance
 */
    public function beforeRender($event) {
        parent::beforeRender($event);
        if ($this->_prefix) {
            $event = new Event($this->_prefix->name() . '.beforeRender', $this->_prefix);
            $this->_prefix->eventManager()->dispatch($event);
        }
    }

}
