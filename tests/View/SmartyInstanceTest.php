<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Test\View;

use Nata\View\Smarty;
use Nata\View\Smarty\CacheResource;
use Nata\View\View;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;
use Smarty\Smarty as SmartyEngine;

/**
 * The Smarty instance of the views is configured with the Smarty 5 API.
 * NATAPHP-8: inheritance_merge_compiled_includes was a Smarty 3 property.
 * NATAPHP-9: caching_type and registerCacheResource() were the Smarty 3 way
 * to use the Nata cache resource. Both created dynamic properties (deprecated
 * in PHP 8.2) or deprecated calls, and never reached Smarty.
 */
class SmartyInstanceTest extends TestCase {

/**
 * Cache settings of a cached view (as View::cache() sets them).
 *
 * @var array
 */
    protected const CACHE_CONFIG = ['key' => 'test', 'config' => 'default', 'duration' => 60, 'groups' => [], 'probability' => 10];

/**
 * Runs a callable and returns what it returned and the deprecations it emitted.
 *
 * @param callable $callable Callable.
 * @return array{0: mixed, 1: array<int, string>}
 */
    protected function _withDeprecations(callable $callable): array {
        $deprecations = [];
        set_error_handler(function ($number, $message) use (&$deprecations) {
            $deprecations[] = $message;

            return true;
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            $result = $callable();
        } finally {
            restore_error_handler();
        }

        return [$result, $deprecations];
    }

/**
 * The Smarty instance of a view, through the method that builds it.
 *
 * @param \Nata\View\View $view View.
 * @param string $method Method.
 * @return \Smarty\Smarty
 */
    protected function _instance(View $view, string $method): SmartyEngine {
        $reflection = new ReflectionMethod($view, $method);
        $reflection->setAccessible(true);

        return $reflection->invoke($view);
    }

/**
 * Marks a view as cached.
 *
 * @param \Nata\View\View $view View.
 * @return \Nata\View\View
 */
    protected function _cached(View $view): View {
        $cacheConfig = new ReflectionProperty($view, '_cacheConfig');
        $cacheConfig->setAccessible(true);
        $cacheConfig->setValue($view, self::CACHE_CONFIG);

        return $view;
    }

/**
 * Without the view cache: no deprecation, includes not merged, Smarty's own
 * cache resource.
 *
 * @return void
 */
    public function testInstanceWithoutCache(): void {
        foreach ([[new Smarty(), '_smarty'], [new View(), '_loadSmarty']] as [$view, $method]) {
            [$smarty, $deprecations] = $this->_withDeprecations(fn () => $this->_instance($view, $method));

            $this->assertSame([], $deprecations, get_class($view));
            $this->assertFalse($smarty->merge_compiled_includes, get_class($view));
            $this->assertNotInstanceOf(CacheResource::class, $smarty->getCacheResource(), get_class($view));
        }
    }

/**
 * With the view cache: no deprecation, the compiled includes merged and the
 * Nata cache resource in use.
 *
 * @return void
 */
    public function testInstanceWithCache(): void {
        foreach ([[new Smarty(), '_smarty'], [new View(), '_loadSmarty']] as [$view, $method]) {
            [$smarty, $deprecations] = $this->_withDeprecations(fn () => $this->_instance($this->_cached($view), $method));

            $this->assertSame([], $deprecations, get_class($view));
            $this->assertTrue($smarty->merge_compiled_includes, get_class($view));
            $this->assertInstanceOf(CacheResource::class, $smarty->getCacheResource(), get_class($view));
        }
    }

}
