<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Test\Core;

use MissingPluginException;
use Nata\Core\App;
use Nata\Core\ComposerPlugins;
use Nata\Core\Configure;
use Nata\Core\Plugin;
use Nata\Http\ActionDispatcher;
use Nata\Routing\Router;
use Nata\View\Smarty;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * External prefixes: an area (controllers, templates, public files) that comes
 * from a Composer package, a plugin with "routes": false, mounted by the app
 * on a host with a Router scope.
 *
 * The fixture lives in tests/test_app/vendor/: acme/site (the area, plugin
 * "Site"), acme/other-plugin (a plugin with "routes": true) and a library.
 */
class ExternalPrefixTest extends TestCase {

/**
 * Vendor dir of the fixture.
 *
 * @var string
 */
    protected string $_vendor;

/**
 * $_SERVER before the test.
 *
 * @var array
 */
    protected array $_server;

/**
 * Fixture, autoloader and a clean router and plugin list.
 *
 * @return void
 */
    protected function setUp(): void {
        $this->_vendor = dirname(__DIR__) . DS . 'test_app' . DS . 'vendor' . DS;
        $this->_server = $_SERVER;

        $loader = require ROOT . 'vendor' . DS . 'autoload.php';
        $loader->addPsr4('Site\\', $this->_vendor . 'acme' . DS . 'site' . DS . 'src' . DS);
        $loader->addPsr4('App\\', dirname(__DIR__) . DS . 'test_app' . DS . 'src' . DS);

        Configure::delete('Plugins.composer');
        Plugin::unload();
        Router::reload();
    }

/**
 * Restore $_SERVER, the plugins and the routes.
 *
 * @return void
 */
    protected function tearDown(): void {
        $_SERVER = $this->_server;
        Configure::delete('Plugins.composer');
        Plugin::unload();
        Router::reload();
    }

/**
 * The app's routes: the area mounted on site.test.
 *
 * @return void
 */
    protected function _mount(): void {
        Router::scope('site.test', ['plugin' => 'Site'], function () {
            Router::connect('/', ['controller' => 'pages', 'action' => 'home']);
            Router::connect('/conversa', ['controller' => 'conversations', 'action' => 'add']);
        });
    }

/**
 * Serve a request on a host (what the web server sets).
 *
 * @param string $host Host.
 * @return void
 */
    protected function _host(string $host): void {
        $_SERVER['SERVER_NAME'] = $host;
        $_SERVER['HTTP_HOST'] = $host;
    }

/**
 * Controller class the dispatcher picks for a parsed route.
 *
 * @param array $params Route params.
 * @return string|false Class name.
 */
    protected function _controller(array $params) {
        $request = new class($params) {
            public array $params;

            public function __construct(array $params) {
                $this->params = $params + ['plugin' => null, 'prefix' => null];
            }

            public function __get($name) {
                return $this->params[$name] ?? null;
            }
        };
        $dispatcher = (new ReflectionClass(ActionDispatcher::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod($dispatcher, '_loadController');
        $method->setAccessible(true);

        return $method->invoke($dispatcher, $request);
    }

/**
 * Discovery finds the area with its options: no routes, plugin namespace.
 *
 * @return void
 */
    public function testDiscoveryLoadsTheAreaWithoutRoutes(): void {
        ComposerPlugins::load($this->_vendor);

        $this->assertTrue(Plugin::loaded('Site'));
        $this->assertSame('Site', Plugin::getNamespace('Site'));
        $this->assertSame(realpath($this->_vendor . 'acme' . DS . 'site') . DS, Plugin::path('Site'));
        $this->assertFalse(Plugin::routes('Site'), 'routes: false registers nothing');
        $this->assertFalse(Plugin::loaded('Library'), 'only nataphp-plugin packages are loaded');
    }

/**
 * On its host the route gives the plugin's controller.
 *
 * @return void
 */
    public function testTheAreaAnswersOnItsHost(): void {
        ComposerPlugins::load($this->_vendor);
        $this->_mount();
        $this->_host('site.test');

        $params = Router::parse('/');

        $this->assertSame('Site', $params['plugin']);
        $this->assertSame('pages', $params['controller']);
        $this->assertSame('home', $params['action']);
        $this->assertSame('Site\Controller\Pages', ltrim((string)$this->_controller($params), '\\'));
    }

/**
 * A route of the area to a controller the package does not have finds no
 * controller (a missing controller error), not the app's controller of that
 * name: the dispatcher used to fall back to it, serving the app on the
 * area's host (and, under a prefix, without the prefix).
 *
 * @return void
 */
    public function testAPluginRouteDoesNotFallBackToTheAppController(): void {
        ComposerPlugins::load($this->_vendor);
        $this->_mount();
        $this->_host('site.test');

        $params = Router::parse('/conversa');
        $this->assertSame('Site', $params['plugin']);
        $this->assertFalse($this->_controller($params));
        $this->assertFalse($this->_controller(['plugin' => 'Site', 'prefix' => 'admin', 'controller' => 'conversations']));

        $this->assertSame('App\Controller\Conversations', ltrim((string)$this->_controller(['controller' => 'conversations']), '\\'), 'without a plugin the app controller is found');
        $this->assertSame('App\Controller\Conversations', ltrim((string)$this->_controller(['prefix' => 'admin', 'controller' => 'conversations']), '\\'), 'an app prefix still falls back to the app controller');
    }

/**
 * On another host the same paths do not answer.
 *
 * @return void
 */
    public function testTheAreaDoesNotAnswerOnOtherHosts(): void {
        ComposerPlugins::load($this->_vendor);
        $this->_mount();
        $this->_host('freguesia.test');

        $this->assertNull(Router::parse('/')['controller']);
        $this->assertNull(Router::parse('/conversa')['controller']);
    }

/**
 * URLs of the area are the mounted paths.
 *
 * @return void
 */
    public function testUrlsOfTheAreaAreTheMountedPaths(): void {
        ComposerPlugins::load($this->_vendor);
        $this->_mount();
        $this->_host('site.test');

        $this->assertSame('/', Router::url(['plugin' => 'Site', 'controller' => 'pages', 'action' => 'home']));
        $this->assertSame('/conversa', Router::url(['plugin' => 'Site', 'controller' => 'conversations', 'action' => 'add']));
    }

/**
 * The app's templates/plugin/Site/ comes before the package's templates.
 *
 * @return void
 */
    public function testAppTemplatesOverrideThePackage(): void {
        ComposerPlugins::load($this->_vendor);

        $view = new Smarty();
        $view->plugin('Site');
        foreach (['_folder' => 'Pages', '_channel' => 'http', '_prefix' => null] as $property => $value) {
            $reflection = new ReflectionProperty($view, $property);
            $reflection->setAccessible(true);
            $reflection->setValue($view, $value);
        }
        $method = new ReflectionMethod($view, '_paths');
        $method->setAccessible(true);
        $paths = array_map(fn ($path) => rtrim($path, DS), $method->invoke($view, 'home'));

        $override = rtrim(App::path('Template' . DS . 'plugin' . DS . 'Site'), DS);
        $package = realpath($this->_vendor . 'acme' . DS . 'site' . DS . 'templates' . DS . 'http' . DS . 'Pages');

        $this->assertNotFalse(array_search($package, $paths, true), "the package's templates are searched:\n" . implode("\n", $paths));
        $this->assertSame($override . DS . 'http' . DS . 'Pages', $paths[0]);
        $this->assertLessThan(array_search($package, $paths, true), array_search($override . DS . 'http' . DS . 'Pages', $paths, true));
    }

/**
 * Plugins.composer.except keeps a package (by package or plugin name) from loading.
 *
 * @return void
 */
    public function testExceptKeepsAPluginFromLoading(): void {
        Configure::write('Plugins.composer', ['except' => ['acme/other-plugin']]);
        ComposerPlugins::load($this->_vendor);

        $this->assertTrue(Plugin::loaded('Site'));
        $this->assertFalse(Plugin::loaded('OtherPlugin'));

        Plugin::unload();
        Configure::write('Plugins.composer', ['except' => ['Site']]);
        ComposerPlugins::load($this->_vendor);

        $this->assertFalse(Plugin::loaded('Site'));
    }

/**
 * Plugins.composer.only loads only the listed packages.
 *
 * @return void
 */
    public function testOnlyLoadsTheListedPlugins(): void {
        Configure::write('Plugins.composer', ['only' => ['acme/site']]);
        ComposerPlugins::load($this->_vendor);

        $this->assertSame(['Site'], Plugin::loaded());
    }

/**
 * Without a list, a discovered plugin with "routes": true registers its
 * routes on every host: the reason for Plugins.composer.
 *
 * @return void
 */
    public function testADiscoveredPluginWithRoutesAnswersOnEveryHost(): void {
        ComposerPlugins::load($this->_vendor);
        $this->_host('freguesia.test');

        $this->assertSame('OtherPlugin', Router::parse('/other')['plugin']);
    }

/**
 * Plugin::load() with 'package' reads the path from installed.json and
 * keeps the app's options.
 *
 * @return void
 */
    public function testLoadByPackageName(): void {
        Plugin::load('Site', ['package' => 'acme/site', 'vendor' => $this->_vendor, 'routes' => false]);

        $this->assertSame(realpath($this->_vendor . 'acme' . DS . 'site') . DS, Plugin::path('Site'));

        ComposerPlugins::load($this->_vendor);
        $this->assertFalse(Plugin::routes('Site'), 'discovery does not load it again');
    }

/**
 * An unknown package is a missing plugin.
 *
 * @return void
 */
    public function testLoadByUnknownPackageName(): void {
        $this->expectException(MissingPluginException::class);

        Plugin::load('Nope', ['package' => 'acme/nope', 'vendor' => $this->_vendor]);
    }

/**
 * The app's generic route does not reach a plugin's controller by its name:
 * /Site.Pages/home gave controller "Site.Pages", which App::className() read as
 * the Site plugin's Pages controller, on any host. A name with a backslash was
 * taken as a class name.
 *
 * @return void
 */
    public function testAPluginControllerIsNotReachableByName(): void {
        ComposerPlugins::load($this->_vendor);
        $this->_mount();
        Router::connect('/:controller/:action/*');
        $this->_host('freguesia.test');

        $params = Router::parse('/Site.Pages/home');
        $this->assertSame('Site.Pages', $params['controller']);
        $this->assertFalse($this->_controller($params)); // v1.6.0: Site\Controller\Pages

        $this->assertFalse($this->_controller(['controller' => 'App\Controller\Conversations']));
        $this->assertFalse($this->_controller(['prefix' => 'a.b', 'controller' => 'conversations']));
        $this->assertSame('App\Controller\Conversations', ltrim((string)$this->_controller(['controller' => 'conversations']), '\\'));
    }

}
