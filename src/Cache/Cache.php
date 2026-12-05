<?php
/**
 * CakePHP(tm) : Rapid Development Framework (http://cakephp.org)
 * Copyright 2005-2012, Cake Software Foundation, Inc. (http://cakefoundation.org)
 *
 * Licensed under The MIT License
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright 2005-2012, Cake Software Foundation, Inc. (http://cakefoundation.org)
 * @link          http://cakephp.org CakePHP(tm) Project
 * @package       Cake.Cache
 * @since         CakePHP(tm) v 1.2.0.4933
 * @license       MIT License (http://www.opensource.org/licenses/mit-license.php)
 */

namespace Nata\Cache;

use Nata\Core\App;
use Nata\Cache\Engine;
use Nata\I18n\Time;
use Nata\Utility\Inflector;
use Nata\Core\Configure;
use Exception;

/**
 * Cache provides a consistent interface to Caching in your application. It allows you
 * to use several different Cache engines, without coupling your application to a specific
 * implementation. It also allows you to change out cache storage or configuration without effecting
 * the rest of your application.
 *
 * You can configure Cache engines in your application's `bootstrap.php` file.  A sample configuration would
 * be
 *
 * {{{
 *    Cache::config('shared', array(
 *        'engine' => 'Apc',
 *        'prefix' => 'my_app_'
 *  ));
 * }}}
 *
 * Or engine by preference/availability order
 *
 * {{{
 *    Cache::config('shared', array(
 *        'engine' => array('Apc', 'File'),
 *        'prefix' => 'my_app_'
 *  ));
 * }}}
 *
 *
 * This would configure an APC cache engine to the 'shared' alias.  You could then read and write
 * to that cache alias by using it for the `$config` parameter in the various Cache methods.  In
 * general all Cache operations are supported by all cache engines.  However, Cache::increment() and
 * Cache::decrement() are not supported by File caching.
 */
class Cache {

/**
 * Cache configuration stack
 * Keeps the permanent/default settings for each cache engine.
 * These settings are used to reset the engines after temporary modification.
 *
 * @var array
 */
    protected static $_config = [];

/**
 * Configs with temporary settings (Cache::set()), reset with the next call
 * to Cache::set(null, $config), done by every write operation.
 *
 * @var array<string, bool>
 */
    protected static $_reset = [];

/**
 * Engine instances keyed by configuration name.
 *
 * @var array
 */
    protected static $_engines = [];


/**
 * Set the cache configuration to use. config() can
 * both create new configurations, return the settings for already configured
 * configurations.
 *
 * To create a new configuration, or to modify an existing configuration permanently:
 *
 * `Cache::config('my_config', array('engine' => 'File', 'path' => TMP));`
 *
 * If you need to modify a configuration temporarily, use Cache::set().
 * To get the settings for a configuration:
 *
 * `Cache::config('default');`
 *
 * There are 5 built-in caching engines:
 *
 * - `FileEngine` - Uses simple files to store content. Poor performance, but good for
 *      storing large objects, or things that are not IO sensitive.
 * - `Apc` - Uses the APC object cache, one of the fastest caching engines.
 * - `Memcache` - Uses the PECL::Memcache extension and Memcached for storage.
 *      Fast reads/writes, and benefits from memcache being distributed.
 * - `Xcache` - Uses the Xcache extension, an alternative to APC.
 * - `Wincache` - Uses Windows Cache Extension for PHP. Supports wincache 1.1.0 and higher.
 *
 * The following keys are used in core cache engines:
 *
 * - `duration` Specify how long items in this cache configuration last.
 * - `groups` List of groups or 'tags' associated to every key stored in this config.
 *      handy for deleting a complete group from cache.
 * - `prefix` Prefix appended to all entries. Good for when you need to share a keyspace
 *      with either another cache config or another application.
 * - `probability` Probability of hitting a cache gc cleanup.  Setting to 0 will disable
 *      cache::gc from ever being called automatically.
 * - `servers' Used by memcache. Give the address of the memcached servers to use.
 * - `compress` Used by memcache. Enables memcache's compressed format.
 * - `serialize` Used by FileCache. Should cache objects be serialized first.
 * - `path` Used by FileCache. Path to where cachefiles should be saved.
 * - `lock` Used by FileCache. Should files be locked before writing to them?
 * - `user` Used by Xcache. Username for XCache
 * - `password` Used by Xcache. Password for XCache
 *
 * @see config/core.inc.php for configuration settings
 * @param string $name Name of the configuration
 * @param array $settings Optional associative array of settings passed to the engine
 * @return array(engine, settings) on success, false on failure
 * @throws Exception
 */
    public static function config($name, array $settings = []) {
        $current = [];

        if (isset(static::$_config[$name])) {
            $current = static::$_config[$name];
        }

        if (!empty($settings)) {
            $current = array_merge($current, $settings);
        }

        if (empty($current['engine'])) {
            return false;
        }

        $engine = $current['engine'];
        if (isset(static::$_engines[$name]) && !$current = static::set($current, null, $name)) {
            return false;
        }

        static::$_config[$name] = $current;

        return compact('engine', 'current');
    }

/**
 * Initializes cache configuration if not yet initialized.
 *
 * @param string $name Name of the config array that needs an engine instance built
 * @return boolean
 */
    private static function _init($config) {
        if (static::isInitialized($config)) {
            return true;
        }
        return static::_buildEngine($config);
    }

/**
 * Finds and builds the instance of the required engine(s) class(es).
 *
 * @param string $name Name of the config array that needs an engine instance built
 * @return boolean
 * @throws Exception
 */
    protected static function _buildEngine($name) {
        if (!isset(static::$_config[$name])) {
            return false;
        }

        $config = static::$_config[$name];
        $engines = (array)$config['engine'];

        foreach ($engines as $engine) {
            list($plugin, $class) = pluginSplit($engine, true);
            $class = Inflector::camelize($class);
            $className = App::className($plugin . $class, 'Cache/Engine');

            /**
             * This will ensure the cache engines are not dependent of autoloader,
             * allowing to be used early in the initialization chain
             */
            if (!$className) {
                return false;
            }

            if (!is_subclass_of($className, '\Nata\Cache\Engine')) {
                throw new Exception('Cache engines must use \Nata\Cache\Engine as a base class.');
            }

            $engine = new $className();
            if ($engine->init($config) === false) {
                continue;
            }

            static::$_engines[$name] = $engine;
            $settings = static::$_engines[$name]->settings();
            $settings['engine'] = $className;
            if ($settings['probability'] && time() % $settings['probability'] === 0) {
                static::$_engines[$name]->gc();
            }

            static::$_config[$name] = static::$_engines[$name]->settings($settings);

            return true;
        }
        return false;
    }

/**
 * Returns an array containing the currently configured Cache settings.
 *
 * @return array Array of configured Cache config names.
 */
    public static function configured() {
        return array_keys(static::$_config);
    }

/**
 * Returns an array containing the initialized Cache engines.
 *
 * @return array Array of initialized engines Cache config names.
 */
    public static function initialized() {
        return array_keys(static::$_engines);
    }

/**
 * Drops a cache engine.  Deletes the cache configuration information
 * If the deleted configuration is the last configuration using an certain engine,
 * the Engine instance is also unset.
 *
 * @param string $name A currently configured cache config you wish to remove.
 * @return boolean success of the removal, returns false when the config does not exist.
 */
    public static function drop($name) {
        if (!isset(static::$_config[$name])) {
            return false;
        }

        unset(static::$_config[$name], static::$_engines[$name]);

        return true;
    }

/**
 * Temporarily change the settings on a cache config. The settings will persist for the next write
 * operation (write, decrement, increment, clear). Any reads that are done before the write, will
 * use the modified settings. If `$settings` is empty, the settings will be reset to the
 * original configuration.
 *
 * Can be called with 2 or 3 parameters. To set multiple values at once.
 *
 * `Cache::set(array('duration' => '+30 minutes'), 'my_config');`
 *
 * Or to set one value.
 *
 * `Cache::set('duration', '+30 minutes', 'my_config');`
 *
 * To reset a config back to the originally configured values.
 *
 * `Cache::set(null, 'my_config');`
 *
 * @param string|array $settings Optional string for simple name-value pair or array
 * @param string $value Optional for a simple name-value pair
 * @param string $config The configuration name you are changing. Defaults to 'default'
 * @return array Array of settings.
 */
    public static function set($settings = [], $value = null, $config = 'default') {
        // set($settings, $config) and set(null, $config): the config is the
        // second argument (it was read only with an array, so the write
        // operations' set(null, $config) reset 'default' instead)
        if (!is_string($settings) && $value !== null) {
            $config = $value;
        }

        if (!isset(static::$_config[$config]) || !isset(static::$_engines[$config])) {
            return false;
        }

        if (!empty($settings)) {
            static::$_reset[$config] = true;
        }

        // One flag per config: a write to another config does not end it
        if (!empty(static::$_reset[$config])) {

            if (empty($settings)) {
                unset(static::$_reset[$config]);
                $settings = static::$_config[$config];
            } else {

                if (is_string($settings) && $value !== null) {
                    $settings = array($settings => $value);
                }

                $settings = array_merge(static::$_config[$config], $settings);

                if (isset($settings['duration']) && !is_numeric($settings['duration'])) {
                    $settings['duration'] = (new Time($settings['duration']))->inSeconds();
                }
            }

            static::$_engines[$config]->settings($settings);
        }

        return static::settings($config);
    }

/**
 * Garbage collection.
 *
 * Permanently remove all expired and deleted data
 *
 * @param string $config [optional] The config name you wish to have garbage collected. Defaults to 'default'
 * @param integer $expires [optional] An expires timestamp. Defaults to NULL
 * @return void
 */
    public static function gc(string $config = 'default', $expires = null) {
        if (!static::_init($config)) {
            return false;
        }
        static::$_engines[$config]->gc($expires);
    }

/**
 * Write data for key into cache. Will automatically use the currently
 * active cache configuration.  To set the currently active configuration use
 * Cache::config()
 *
 * ### Usage:
 *
 * Writing to the active cache config:
 *
 * `Cache::write('cached_data', $data);`
 *
 * Writing to a specific cache config:
 *
 * `Cache::write('cached_data', $data, 'long_term');`
 *
 * @param string $key Identifier for the data
 * @param mixed $value Data to be cached - anything except a resource
 * @param string $config Optional string configuration name to write to. Defaults to 'default'
 * @return boolean True if the data was successfully cached, false on failure
 */
    public static function write(string $key, $value, string $config = 'default'): bool {
        $settings = static::settings($config);

        if (empty($settings)) {
            return false;
        }

        $key = static::$_engines[$config]->key($key);

        if (!$key || is_resource($value)) {
            return false;
        }

        $success = static::$_engines[$config]->write($settings['prefix'] . $key, $value, $settings['duration']);

        static::set(null, $config);

        if ($success === false && $value !== '') {
            trigger_error(
                sprintf(
                    "%s cache was unable to write '%s' to %s cache.",
                    $config,
                    $key,
                    $settings['engine']
                ),
                E_USER_WARNING
            );
        }

        return $success;
    }

/**
 * Read a key from the cache. Will automatically use the currently
 * active cache configuration. To set the currently active configuration use
 * Cache::config().
 *
 * ### Usage:
 *
 * Reading from the active cache configuration.
 *
 * `Cache::read('my_data');`
 *
 * Reading from a specific cache configuration.
 *
 * `Cache::read('my_data', 'long_term');`
 *
 * @param string $key Identifier for the data
 * @param string $config optional name of the configuration to use. Defaults to 'default'
 * @return mixed The cached data, or false if the data doesn't exist, has expired, or if there was an error fetching it
 */
    public static function read(string $key, string $config = 'default') {
        $settings = static::settings($config);
        if (empty($settings)) {
            return null;
        }

        $key = static::$_engines[$config]->key($key);
        if (!$key) {
            return null;
        }

        return static::$_engines[$config]->read($settings['prefix'] . $key);
    }

/**
 * Provides the ability to easily do read-through caching.
 *
 * When called if the $key is not set in $config, the $callable function
 * will be invoked. The results will then be stored into the cache config
 * at key.
 *
 * Examples:
 *
 * Using a Closure to provide data, assume `$this` is a Table object:
 *
 * ```
 * $results = Cache::remember('all_articles', function () {
 *      return $this->find('all')->toArray();
 * });
 * ```
 *
 * @param string $key The cache key to read/store data at.
 * @param callable $callable The callable that provides data in the case when
 *   the cache key is empty. Can be any callable type supported by your PHP.
 * @param string $config The cache configuration to use for this operation.
 *   Defaults to default.
 * @return mixed If the key is found: the cached data, false if the data
 *   missing/expired, or an error. If the key is not found: boolean of the
 *   success of the write
 */
    public static function remember(string $key, callable $callable, $config = 'default') {
        $value = static::read($key, $config);
        if ($value === null) {
            $value = $callable();
            if ($value !== null) {
                static::write($key, $value, $config);
            }
        }
        return $value;
    }

/**
 * Check if key exists. Will automatically use the currently
 * active cache configuration. To set the currently active configuration use
 * Cache::config().
 *
 * @param string $key Identifier for the data
 * @param string $config optional name of the configuration to use. Defaults to 'default'
 * @return bool True if key exists, false otherwise
 */
    public static function check($key, $config = 'default') {
        $settings = static::settings($config);
        if (!$settings) {
            return false;
        }

        $key = static::$_engines[$config]->key($key);
        if (!$key) {
            return false;
        }

        return static::$_engines[$config]->check($settings['prefix'] . $key);
    }

/**
 * Consume the key's data.
 * Returns and deletes the value from cache.
 *
 * @param string $key Identifier for the data
 * @param string $config optional name of the configuration to use. Defaults to 'default'
 * @return mixed The cached data, or null if the data doesn't exist, has expired, or if there was an error fetching it
 */
    public static function consume($key, $config = 'default') {
        $data = static::read($key, $config);
        static::delete($key, $config);
        return $data;
    }

/**
 * Increment a number under the key and return incremented value.
 *
 * @param string $key Identifier for the data
 * @param integer $offset How much to add
 * @param string $config Optional string configuration name. Defaults to 'default'
 * @return mixed new value, or false if the data doesn't exist, is not integer,
 *    or if there was an error fetching it.
 */
    public static function increment($key, $offset = 1, $config = 'default') {
        $settings = static::settings($config);
        if (empty($settings)) {
            return false;
        }

        $key = static::$_engines[$config]->key($key);

        if (!$key || !is_integer($offset) || $offset < 0) {
            return false;
        }

        $success = static::$_engines[$config]->increment($settings['prefix'] . $key, $offset);

        static::set(null, $config);

        return $success;
    }

/**
 * Decrement a number under the key and return decremented value.
 *
 * @param string $key Identifier for the data
 * @param integer $offset How much to subtract
 * @param string $config Optional string configuration name. Defaults to 'default'
 * @return mixed new value, or false if the data doesn't exist, is not integer,
 *   or if there was an error fetching it
 */
    public static function decrement($key, $offset = 1, $config = 'default') {
        $settings = static::settings($config);
        if (empty($settings)) {
            return false;
        }

        $key = static::$_engines[$config]->key($key);

        if (!$key || !is_integer($offset) || $offset < 0) {
            return false;
        }

        $success = static::$_engines[$config]->decrement($settings['prefix'] . $key, $offset);

        static::set(null, $config);

        return $success;
    }

/**
 * Delete a key from the cache.
 *
 * ### Usage:
 *
 * Deleting from the active cache configuration.
 *
 * `Cache::delete('my_data');`
 *
 * Deleting from a specific cache configuration.
 *
 * `Cache::delete('my_data', 'long_term');`
 *
 * @param string $key Identifier for the data
 * @param string $config name of the configuration to use. Defaults to 'default'
 * @return boolean True if the value was successfully deleted, false if it didn't exist or couldn't be removed
 */
    public static function delete($key, $config = 'default') {
        $settings = static::settings($config);
        if (empty($settings)) {
            return false;
        }

        $key = static::$_engines[$config]->key($key);
        if (!$key) {
            return false;
        }
        $success = static::$_engines[$config]->delete($settings['prefix'] . $key);
        static::set(null, $config);
        return $success;
    }

/**
 * Delete all keys from the cache.
 *
 * @param boolean $check if true will check expiration, otherwise delete all
 * @param string $config name of the configuration to use. Defaults to 'default'
 * @return boolean True if the cache was successfully cleared, false otherwise
 */
    public static function clear($check = false, $config = 'default') {
        if (!static::_init($config)) {
            return false;
        }
        $success = static::$_engines[$config]->clear($check);
        static::set(null, $config);
        return $success;
    }

/**
 * Delete all keys from the cache belonging to the same group.
 *
 * @param string $group name of the group to be cleared
 * @param string $config name of the configuration to use. Defaults to 'default'
 * @return boolean True if the cache group was successfully cleared, false otherwise
 */
    public static function clearGroup($group, $config = 'default') {
        if (!static::_init($config)) {
            return false;
        }

        $success = static::$_engines[$config]->clearGroup($group);

        static::set(null, $config);

        return $success;
    }

/**
 * Read a key from the cache. Will automatically use the currently
 * active cache configuration. To set the currently active configuration use
 * Cache::config().
 *
 * ### Usage:
 *
 * Reading from the active cache configuration.
 *
 * `Cache::read('my_data');`
 *
 * Reading from a specific cache configuration.
 *
 * `Cache::read('my_data', 'long_term');`
 *
 * @param string $key Identifier for the data
 * @param string $config optional name of the configuration to use. Defaults to 'default'
 * @return mixed The cached data, or false if the data doesn't exist, has expired, or if there was an error fetching it
 */
    public static function info(string $key, $config = 'default') {
        $settings = static::settings($config);
        if (empty($settings)) {
            return false;
        }

        $key = static::$_engines[$config]->key($key);
        if (!$key) {
            return null;
        }

        return static::$_engines[$config]->info($settings['prefix'] . $key);
    }

/**
 * Check if Cache has initialized a working config for the given name.
 *
 * @param string $config name of the configuration to use. Defaults to 'default'
 * @return boolean Whether or not the config name has been initialized.
 */
    public static function isInitialized($config = 'default') {
        return isset(static::$_engines[$config]);
    }

/**
 * Return the settings for the named cache engine.
 *
 * @param string $name Name of the configuration to get settings for. Defaults to 'default'
 * @return array If successfull initialization, list of settings for this engine
 *  empty array otherwise
 * @see Cache::config()
 */
    public static function settings($name = 'default'): ?array {
        if (!static::_init($name)) {
            return null;
        }
        return static::$_engines[$name]->settings();
    }

}
