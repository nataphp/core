<?php
/**
 * NataPHP Framework
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * Copyright (c) Cake Software Foundation, Inc. (http://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @since         NataPHP 2.0.0
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\View\Smarty;

use Nata\Cache\Cache;
use Smarty\Cacheresource\KeyValueStore;
use Smarty\Smarty;

/**
 * Nata Cache resource for Smarty 5: the rendered views are kept in a Nata
 * cache configuration (View::cache($key, $config)).
 *
 * Smarty's KeyValueStore does the work (cache ids, timestamps, invalidation of
 * a template, a cache id or everything, locks); this class only reads, writes
 * and deletes its keys in the Nata cache. Keys are sha1-hashed, so that any
 * template name or cache id is a valid cache key.
 *
 * Emptying the whole view cache (Smarty::clearAllCache()) is done by
 * invalidation (KeyValueStore's default), never by clearing the Nata cache
 * configuration, which may hold other values.
 */
class CacheResource extends KeyValueStore {

/**
 * Cache settings of the view (View::cache()): `config` is the name of the Nata
 * cache configuration.
 *
 * @var array
 */
    protected array $_config;

/**
 * Constructor.
 *
 * @param array $config Cache settings of the view (`config`: Nata cache configuration).
 */
    public function __construct(array $config) {
        $this->_config = $config;
    }

/**
 * Empties the cache of a template (and cache id, compile id).
 *
 * KeyValueStore::clear() builds the key from the template name as given and a
 * uid read before Smarty joins its template folders, so it never matches the
 * key written by populate() (Smarty 5.9: "file:" resource and uid of the
 * template's source). Here the key is built from the template's source, as
 * populate() does. Without a template name, KeyValueStore's invalidation by
 * cache id or compile id applies.
 *
 * @param \Smarty\Smarty $smarty Smarty.
 * @param string|null $resource_name Template.
 * @param string|null $cache_id Cache id.
 * @param string|null $compile_id Compile id.
 * @param int|null $exp_time Ignored.
 * @return int -1 (unknown number).
 */
    public function clear(Smarty $smarty, $resource_name, $cache_id, $compile_id, $exp_time) {
        if ($resource_name === null || $resource_name === '') {
            return parent::clear($smarty, $resource_name, $cache_id, $compile_id, $exp_time);
        }
        $source = $smarty->createTemplate($resource_name)->getSource();
        $uid = $source->exists ? (string)$source->uid : '';
        $cid = $uid . '#' . $this->sanitize($source->resource) . '#' . $this->sanitize($cache_id) . '#' . $this->sanitize($compile_id);
        $this->delete([$cid]);
        $this->invalidate($cid, $resource_name, $cache_id, $compile_id, $uid);

        return -1;
    }

/**
 * Values of some keys (a missing key is null).
 *
 * @param array $keys Keys.
 * @return array Key => value.
 */
    protected function read(array $keys) {
        $values = [];
        foreach ($keys as $key) {
            $value = Cache::read($this->_cacheKey($key), $this->_cacheConfig());
            $values[$key] = $value === false ? null : $value;
        }

        return $values;
    }

/**
 * Saves some values. The duration is the one of the Nata cache configuration.
 *
 * @param array $keys Key => value.
 * @param int|null $expire Lifetime asked by Smarty (the configuration's duration applies).
 * @return bool
 */
    protected function write(array $keys, $expire = null) {
        $written = true;
        foreach ($keys as $key => $value) {
            $written = Cache::write($this->_cacheKey($key), $value, $this->_cacheConfig()) && $written;
        }

        return $written;
    }

/**
 * Deletes some keys.
 *
 * @param array $keys Keys.
 * @return bool
 */
    protected function delete(array $keys) {
        foreach ($keys as $key) {
            Cache::delete($this->_cacheKey($key), $this->_cacheConfig());
        }

        return true;
    }

/**
 * Nata cache configuration of the view.
 *
 * @return string
 */
    protected function _cacheConfig(): string {
        return (string)($this->_config['config'] ?? 'default');
    }

/**
 * Nata cache key of a Smarty key.
 *
 * @param string $key Smarty key (template uid, name, cache id, compile id, or an invalidation key).
 * @return string
 */
    protected function _cacheKey(string $key): string {
        return 'view_' . sha1($key);
    }

}
