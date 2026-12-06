<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Test\View;

use Nata\Core\App;
use Nata\View\View;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;

/**
 * NATAPHP-10: the base View (used by exists() and the other View methods)
 * searches a plugin's templates in the same order as the Smarty view: the
 * app's override folder, then the plugin, then the app. It searched the app
 * first, so an app's layout.tpl hid the plugin's.
 */
class ViewTemplatePathsTest extends TestCase {

    protected function _paths(View $view, string $template): array {
        $method = new ReflectionMethod(View::class, '_paths');
        $method->setAccessible(true);

        return $method->invoke($view, $template);
    }

    protected function _view(?string $plugin): View {
        $view = new View();
        foreach (['_plugin' => $plugin, '_folder' => 'Pages', '_channel' => 'http'] as $property => $value) {
            $reflection = new ReflectionProperty(View::class, $property);
            $reflection->setAccessible(true);
            $reflection->setValue($view, $value);
        }

        return $view;
    }

    protected function _position(array $paths, string $folder): int {
        $position = array_search($folder, array_map(fn ($path) => rtrim($path, DS), $paths), true);
        $this->assertNotFalse($position, $folder . " is not searched:\n" . implode("\n", $paths));

        return (int)$position;
    }

    public function testThePluginComesBeforeTheApp(): void {
        $paths = $this->_paths($this->_view('Site'), 'layout');

        $override = rtrim(App::path('Template' . DS . 'plugin' . DS . 'Site'), DS);
        $plugin = rtrim(App::path('Template' . DS . 'http', 'Site'), DS);
        $app = rtrim(App::path('Template' . DS . 'http'), DS);

        $this->assertSame($override . DS . 'http' . DS . 'Pages', rtrim($paths[0], DS));
        $this->assertLessThan($this->_position($paths, $plugin), $this->_position($paths, $override));
        $this->assertLessThan($this->_position($paths, $app), $this->_position($paths, $plugin));
    }

    public function testWithoutPluginTheAppComesFirst(): void {
        $paths = $this->_paths($this->_view(null), 'index');

        $this->assertSame(rtrim(App::path('Template' . DS . 'http' . DS . 'Pages'), DS), rtrim($paths[0], DS));
        foreach ($paths as $path) {
            $this->assertStringNotContainsString(DS . 'plugin' . DS, $path);
        }
    }

}
