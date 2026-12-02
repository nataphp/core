<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Test\View;

use Nata\View\Smarty;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;
use Smarty\Smarty as SmartyEngine;

/**
 * NATAPHP-8: the Smarty instance of the view sets merge_compiled_includes with
 * the Smarty 5 API. The Smarty 3 property inheritance_merge_compiled_includes
 * was a dynamic property (deprecated in PHP 8.2) that never reached Smarty.
 */
class SmartyInstanceTest extends TestCase {

/**
 * The Smarty instance of a view.
 *
 * @param \Nata\View\Smarty $view View.
 * @return \Smarty\Smarty
 */
    protected function _instance(Smarty $view): SmartyEngine {
        $method = new ReflectionMethod($view, '_smarty');
        $method->setAccessible(true);

        return $method->invoke($view);
    }

/**
 * Creating the instance emits no deprecation; includes are not merged.
 *
 * @return void
 */
    public function testInstanceWithoutDynamicProperties(): void {
        $deprecations = [];
        set_error_handler(function ($number, $message) use (&$deprecations) {
            $deprecations[] = $message;

            return true;
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            $smarty = $this->_instance(new Smarty());
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $deprecations);
        $this->assertFalse($smarty->merge_compiled_includes);
    }

/**
 * With the view cache, the compiled includes are merged. (The cache itself is
 * NATAPHP-9: its caching_type is still a Smarty 3 property, so this test
 * ignores the deprecation it emits.)
 *
 * @return void
 */
    public function testCacheMergesCompiledIncludes(): void {
        $view = new Smarty();
        $cacheConfig = new ReflectionProperty($view, '_cacheConfig');
        $cacheConfig->setAccessible(true);
        $cacheConfig->setValue($view, ['key' => 'test', 'config' => 'default', 'duration' => 60]);

        set_error_handler(fn () => true, E_DEPRECATED);
        try {
            $smarty = $this->_instance($view);
        } finally {
            restore_error_handler();
        }

        $this->assertTrue($smarty->merge_compiled_includes);
    }

}
