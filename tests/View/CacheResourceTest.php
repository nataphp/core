<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Test\View;

use Nata\Cache\Cache;
use Nata\View\Smarty\CacheResource;
use PHPUnit\Framework\TestCase;
use Smarty\Smarty as SmartyEngine;

/**
 * NATAPHP-9: the view cache keeps the rendered templates in a Nata cache
 * configuration, with Smarty 5 (the resource did not even load: it was
 * written for the Smarty 3 API).
 */
class CacheResourceTest extends TestCase {

/**
 * Nata cache configuration of the test.
 *
 * @var string
 */
    protected const CONFIG = 'view_cache_test';

/**
 * Folder of the test (templates, compiled templates, cache).
 *
 * @var string
 */
    protected string $_path;

/**
 * A file cache of its own and a template, emptied before each test.
 *
 * @return void
 */
    protected function setUp(): void {
        $this->_path = TMP . 'view_cache_test' . DS;
        foreach (['templates', 'compile', 'cache'] as $folder) {
            if (!is_dir($this->_path . $folder)) {
                mkdir($this->_path . $folder, 0777, true);
            }
        }
        file_put_contents($this->_path . 'templates' . DS . 'greeting.tpl', 'Olá {$name}');
        Cache::config(self::CONFIG, [
            'engine' => 'File',
            'path' => $this->_path . 'cache' . DS,
            'duration' => '+1 hour',
            'prefix' => 'vct_',
        ]);
        Cache::clear(false, self::CONFIG);
    }

/**
 * Empty the cache.
 *
 * @return void
 */
    protected function tearDown(): void {
        Cache::clear(false, self::CONFIG);
    }

/**
 * A Smarty with the Nata cache resource.
 *
 * @return \Smarty\Smarty
 */
    protected function _smarty(): SmartyEngine {
        $smarty = new SmartyEngine();
        $smarty->setTemplateDir($this->_path . 'templates' . DS);
        $smarty->setCompileDir($this->_path . 'compile' . DS);
        $smarty->setCacheResource(new CacheResource(['config' => self::CONFIG]));
        $smarty->setCaching(SmartyEngine::CACHING_LIFETIME_CURRENT);
        $smarty->setCacheLifetime(3600);

        return $smarty;
    }

/**
 * Renders the template with a name.
 *
 * @param string $name Name.
 * @param string $cacheId Cache id.
 * @return string Output.
 */
    protected function _render(string $name, string $cacheId = 'a|b'): string {
        $smarty = $this->_smarty();
        $smarty->assign('name', $name);

        return $smarty->fetch('greeting.tpl', $cacheId);
    }

/**
 * The second rendering comes from the Nata cache; clearing the template, a
 * cache id group or everything renders it again.
 *
 * @return void
 */
    public function testRendersFromTheNataCache(): void {
        $this->assertSame('Olá Ana', $this->_render('Ana'));
        $this->assertTrue($this->_smarty()->isCached('greeting.tpl', 'a|b'));
        $this->assertSame('Olá Ana', $this->_render('Rui'));
        $this->assertSame('Olá Rui', $this->_render('Rui', 'c'));

        $this->_smarty()->clearCache('greeting.tpl', 'a|b');
        $this->assertSame('Olá Rui', $this->_render('Rui'));

        $this->_smarty()->clearCache(null, 'a');
        $this->assertSame('Olá Eva', $this->_render('Eva'));

        $this->_smarty()->clearAllCache();
        $this->assertSame('Olá Teo', $this->_render('Teo'));
        $this->assertSame('Olá Teo', $this->_render('Zé'));
    }

/**
 * Emptying the whole view cache never clears the Nata cache configuration
 * (it may hold other values).
 *
 * @return void
 */
    public function testClearAllKeepsOtherValues(): void {
        Cache::write('other_value', 'kept', self::CONFIG);
        $this->_render('Ana');

        $this->_smarty()->clearAllCache();

        $this->assertSame('kept', Cache::read('other_value', self::CONFIG));
    }

}
