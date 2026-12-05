<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Test\Core;

use FilesystemIterator;
use Nata\Core\ComposerPlugins;
use Nata\Core\PluginAssets;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Public files of the plugins installed with Composer, copied at install time.
 *
 * Fixture: tests/test_app/vendor/. acme/site declares "public": true and has
 * public/; acme/other-plugin has public/ but does not declare it.
 */
class PluginAssetsTest extends TestCase {

/**
 * Vendor dir of the fixture.
 *
 * @var string
 */
    protected string $_vendor;

/**
 * Temporary project root.
 *
 * @var string
 */
    protected string $_project;

/**
 * Fixture and an empty project folder.
 *
 * @return void
 */
    protected function setUp(): void {
        $this->_vendor = dirname(__DIR__) . DS . 'test_app' . DS . 'vendor';
        $this->_project = sys_get_temp_dir() . DS . 'nata-plugin-assets-' . bin2hex(random_bytes(6));
        mkdir($this->_project);
    }

/**
 * Remove the project folder.
 *
 * @return void
 */
    protected function tearDown(): void {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->_project, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->_project);
    }

/**
 * The descriptors are read without the app's cache.
 *
 * @return void
 */
    public function testDescriptorsAreReadWithoutTheCache(): void {
        $descriptors = array_column(ComposerPlugins::descriptors($this->_vendor), null, 'name');

        $this->assertSame(['Site', 'OtherPlugin'], array_keys($descriptors));
        $this->assertTrue($descriptors['Site']['public']);
        $this->assertFalse($descriptors['OtherPlugin']['public']);
    }

/**
 * Only the plugins that declare public files are copied, to public/plugin/<name>/.
 *
 * @return void
 */
    public function testCopiesThePublicFilesOfThePluginsThatDeclareThem(): void {
        $copied = PluginAssets::sync($this->_project, $this->_vendor);

        $this->assertSame(['Site' => 2], $copied);
        $target = $this->_project . DS . 'public' . DS . 'plugin' . DS;
        $this->assertFileEquals($this->_vendor . DS . 'acme' . DS . 'site' . DS . 'public' . DS . 'css' . DS . 'site.css', $target . 'site' . DS . 'css' . DS . 'site.css');
        $this->assertFileExists($target . 'site' . DS . 'img' . DS . 'capturas' . DS . 'home.txt');
        $this->assertDirectoryDoesNotExist($target . 'other-plugin', 'a plugin that does not declare "public" is not copied');
    }

/**
 * Running again overwrites the files.
 *
 * @return void
 */
    public function testOverwritesOnUpdate(): void {
        $file = $this->_project . DS . 'public' . DS . 'plugin' . DS . 'site' . DS . 'css' . DS . 'site.css';
        PluginAssets::sync($this->_project, $this->_vendor);
        file_put_contents($file, 'old');

        PluginAssets::sync($this->_project, $this->_vendor);

        $this->assertStringContainsString('body', (string)file_get_contents($file));
    }

/**
 * A project without installed.json copies nothing.
 *
 * @return void
 */
    public function testWithoutInstalledPackagesCopiesNothing(): void {
        $this->assertSame([], PluginAssets::sync($this->_project));
        $this->assertDirectoryDoesNotExist($this->_project . DS . 'public');
    }

}
