<?php
/**
 * Redis storage engine for cache.
 *
 *
 * PHP 5
 *
 * CakePHP(tm) : Rapid Development Framework (http://cakephp.org)
 * Copyright 2005-2012, Cake Software Foundation, Inc. (http://cakefoundation.org)
 *
 * Licensed under The MIT License
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright 2005-2012, Cake Software Foundation, Inc. (http://cakefoundation.org)
 * @link          http://cakephp.org CakePHP(tm) Project
 * @package       Cake.Cache.Engine
 * @since         CakePHP(tm) v 2.2
 * @license       MIT License (http://www.opensource.org/licenses/mit-license.php)
 */

namespace Nata\Cache\Engine;

use Nata\Cache\Engine;

/**
 * Redis storage engine for cache.
 */
class Redis extends Engine {

/**
 * Redis wrapper.
 *
 * @var \Redis
 */
    protected $_Redis = null;

/**
 * Settings
 *
 *  - server = string url or ip to the Redis server host
 *  - port = integer port number to the Redis server (default: 6379)
 *  - timeout = float timeout in seconds (default: 0)
 *  - persistent = bool Connects to the Redis server with a persistent connection (default: true)
 *
 * @var array
 */
    public $settings = array();

/**
 * Initialize the Cache Engine
 *
 * Called automatically by the cache frontend
 * To reinitialize the settings call Cache::engine('EngineName', [optional] settings = array());
 *
 * @param array $settings array of setting for the engine
 * @return boolean True if the engine has been successfully initialized, false if not
 */
    public function init($settings = array()) {
        if (!class_exists('Redis')) {
            return false;
        }

        // A prefix of its own, like the other engines: without one, clear() deleted
        // every key of the Redis database (other apps', sessions)
        if (!isset($settings['prefix'])) {
            $settings['prefix'] = $this->_getAutoPrefix();
        }

        parent::init(array_merge(array(
            'engine' => 'Redis',
            'prefix' => null,
            'server' => '127.0.0.1',
            'port' => 6379,
            'timeout' => 0,
            'persistent' => true
            ), $settings)
        );

        return $this->_connect();
    }

/**
 * Connects to a Redis server
 *
 * @return boolean True if Redis server was connected
 */
    protected function _connect() {
        $return = false;
        try {
            $this->_Redis = new \Redis();
            if (empty($this->_settings['persistent'])) {
                $return = $this->_Redis->connect($this->_settings['server'], $this->_settings['port'], $this->_settings['timeout']);
            } else {
                $return = $this->_Redis->pconnect($this->_settings['server'], $this->_settings['port'], $this->_settings['timeout']);
            }
        } catch (\RedisException $e) {
            // The global class: "RedisException" resolved to Nata\Cache\Engine\RedisException,
            // so a server down threw instead of falling back to the next engine
            return false;
        }
        return $return;
    }

/**
 * Read information about given key.
 *
 * @param string $key Identifier for the data
 * @return array Information
 */
    public function info($key) {
        return null;
    }

/**
 * Write data for key into cache.
 *
 * @param string $key Identifier for the data
 * @param mixed $value Data to be cached
 * @param integer $duration How long to cache the data, in seconds
 * @return boolean True if the data was successfully cached, false on failure
 */
    public function write($key, $value, $duration) {
        if (!is_int($value)) {
            $value = serialize($value);
        }
        if ($duration === 0) {
            return $this->_Redis->set($key, $value);
        }

        return $this->_Redis->setex($key, $duration, $value);
    }

/**
 * Read a key from the cache
 *
 * @param string $key Identifier for the data
 * @return mixed The cached data, or false if the data doesn't exist, has expired, or if there was an error fetching it
 */
    public function read($key) {
        $value = $this->_Redis->get($key);
        // A missing key is null, as in the other engines: Cache::remember() tests for
        // null, and with false it never called its callable
        if ($value === false || $value === null) {
            return null;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int)$value;
        }
        if (is_string($value)) {
            $value = unserialize($value);
        }
        return $value;
    }

/**
 * Check key if exists.
 *
 * @param string $key Identifier for the data
 * @return bool True if exists, false otherwise
 */
    public function check($key) {
        return $this->_Redis->exists($key);
    }

/**
 * Increments the value of an integer cached key
 *
 * @param string $key Identifier for the data
 * @param integer $offset How much to increment
 * @return New incremented value, false otherwise
 * @throws CacheException when you try to increment with compress = true
 */
    public function increment($key, $offset = 1) {
        return (int)$this->_Redis->incrBy($key, $offset);
    }

/**
 * Decrements the value of an integer cached key
 *
 * @param string $key Identifier for the data
 * @param integer $offset How much to subtract
 * @return New decremented value, false otherwise
 * @throws CacheException when you try to decrement with compress = true
 */
    public function decrement($key, $offset = 1) {
        return (int)$this->_Redis->decrBy($key, $offset);
    }

/**
 * Delete a key from the cache
 *
 * @param string $key Identifier for the data
 * @return boolean True if the value was successfully deleted, false if it didn't exist or couldn't be removed
 */
    public function delete($key) {
        // del(): delete() is an alias that phpredis 6 removed
        return $this->_Redis->del($key) > 0;
    }

/**
 * Delete all keys from the cache
 *
 * @param boolean $check
 * @return boolean True if the cache was successfully cleared, false otherwise
 */
    public function clear($check) {
        if ($check) {
            return true;
        }
        // Never the whole database: only the keys of this configuration's prefix
        $prefix = (string)$this->_settings['prefix'];
        if ($prefix === '') {
            return false;
        }

        // SCAN, not KEYS (which blocks the server, and getKeys() is gone in phpredis 6)
        $iterator = null;
        do {
            $keys = $this->_Redis->scan($iterator, $prefix . '*', 1000);
            if (!empty($keys)) {
                $this->_Redis->del($keys);
            }
        } while ($iterator > 0);

        return true;
    }

/**
 * Returns the `group value` for each of the configured groups
 * If the group initial value was not found, then it initializes
 * the group accordingly.
 *
 * @return array
 **/
    public function groups() {
        $result = array();
        foreach ($this->_settings['groups'] as $group) {
            $value = $this->_Redis->get($this->_settings['prefix'] . $group);
            if (!$value) {
                $value = 1;
                $this->_Redis->set($this->_settings['prefix'] . $group, $value);
            }
            $result[] = $group . $value;
        }
        return $result;
    }

/**
 * Increments the group value to simulate deletion of all keys under a group
 * old values will remain in storage until they expire.
 *
 * @return boolean success
 **/
    public function clearGroup($group) {
        return (bool)$this->_Redis->incr($this->_settings['prefix'] . $group);
    }

/**
 * Disconnects from the redis server
 *
 * @return voind
 **/
    public function __destruct() {
        if (!$this->_settings['persistent']) {
            $this->_Redis->close();
        }
    }
}
