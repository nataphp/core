<?php
/**
 * NATAPHP – Redis cache engine: prefix, clear(), missing keys, server down.
 */

namespace {
    // A stand-in for the phpredis extension when it is not installed, enough
    // for the engine; the tests are skipped when the real one is loaded.
    if (!class_exists('Redis')) {
        class RedisException extends Exception {}

        class Redis {
            public static bool $fake = true;
            public static bool $down = false;
            public static array $store = [];
            public function connect($host, $port, $timeout) { return $this->pconnect($host, $port, $timeout); }
            public function pconnect($host, $port, $timeout) {
                if (self::$down) {
                    throw new RedisException('Connection refused');
                }
                return true;
            }
            public function get($key) { return self::$store[$key] ?? false; }
            public function set($key, $value) { self::$store[$key] = (string)$value; return true; }
            public function setex($key, $ttl, $value) { return $this->set($key, $value); }
            public function exists($key) { return isset(self::$store[$key]) ? 1 : 0; }
            public function del($keys) {
                $count = 0;
                foreach ((array)$keys as $key) {
                    $count += isset(self::$store[$key]) ? 1 : 0;
                    unset(self::$store[$key]);
                }
                return $count;
            }
            public function scan(&$iterator, $pattern = null, $count = 0) {
                $iterator = 0;
                return array_values(array_filter(array_keys(self::$store), fn ($key) => fnmatch((string)$pattern, $key)));
            }
            public function close() {}
        }
    }
}

namespace Nata\Test\Cache {

    use Nata\Cache\Cache;
    use PHPUnit\Framework\TestCase;
    use Redis;

    /**
     * - Without a prefix of its own (the default was null), clear() deleted every
     *   key of the Redis database, other apps' and sessions included.
     * - read() of a missing key gave false, so Cache::remember() (which tests for
     *   null) never called its callable and returned false.
     * - The connection error was caught as Nata\Cache\Engine\RedisException, which
     *   does not exist: a server down threw instead of falling back to the next engine.
     */
    class RedisEngineTest extends TestCase {

        private static int $_count = 0;

        protected function setUp(): void {
            if (!property_exists(Redis::class, 'fake')) {
                $this->markTestSkipped('The phpredis extension is installed: these tests use a stand-in.');
            }
            Redis::$store = [];
            Redis::$down = false;
        }

        private function _config(array $settings = []): string {
            $name = 'redis_engine_' . (++self::$_count);
            Cache::config($name, $settings + ['engine' => 'Redis', 'probability' => 0]);

            return $name;
        }

        public function testClearKeepsOtherKeys(): void {
            $config = $this->_config();
            Redis::$store['other_app:session:abc'] = 'foreign';
            Cache::write('mine', 'value', $config);

            $this->assertNotEmpty(Cache::settings($config)['prefix']);
            $this->assertSame('value', Cache::read('mine', $config));

            Cache::clear(false, $config);

            $this->assertNull(Cache::read('mine', $config));
            $this->assertSame('foreign', Redis::$store['other_app:session:abc']);
        }

        public function testMissingKeyIsNullAndRememberComputes(): void {
            $config = $this->_config();
            $calls = 0;

            $this->assertNull(Cache::read('missing', $config));
            $this->assertSame('computed', Cache::remember('missing', function () use (&$calls) {
                $calls++;
                return 'computed';
            }, $config));
            $this->assertSame(1, $calls);
            $this->assertSame('computed', Cache::read('missing', $config));
            $this->assertTrue(Cache::delete('missing', $config));
        }

        public function testServerDownFallsBackToTheNextEngine(): void {
            Redis::$down = true;
            $config = $this->_config(['engine' => ['Redis', 'File'], 'path' => TMP]);

            Cache::write('k', 'v', $config);

            $this->assertSame('v', Cache::read('k', $config));
        }

    }

}
