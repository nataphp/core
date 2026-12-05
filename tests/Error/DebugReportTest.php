<?php
/**
 * NataPHP Framework
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Test\Error;

use Nata\Core\Configure;
use Nata\Error\DebugReport;
use Nata\View\Smarty;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

/**
 * What the debug error page shows: the stack with code and arguments, the
 * causes, the SQL of a database error, the request with its secrets masked,
 * and the same as text; and the page itself.
 */
class DebugReportTest extends TestCase {

    private array $_config = [];

    protected function setUp(): void {
        foreach (['debug', 'development', 'Config'] as $key) {
            $this->_config[$key] = Configure::read($key);
        }
    }

    protected function tearDown(): void {
        foreach ($this->_config as $key => $value) {
            Configure::write($key, $value);
        }
    }

/**
 * An exception thrown inside _throw(), called from the test with arguments.
 */
    private function _exception(?Throwable $previous = null): Throwable {
        try {
            $this->_throw('visible', strrev('2retnuh'), $previous); // not written whole: the page shows this line
        } catch (Throwable $exception) {
            return $exception;
        }
        $this->fail('Nothing was thrown');
    }

    private function _throw(string $name, #[\SensitiveParameter] string $password, ?Throwable $previous): void {
        throw new RuntimeException("Bad <b>input</b>\nsecond line", 7, $previous);
    }

/**
 * A request with the methods DebugReport reads.
 */
    private function _request(): object {
        return new class {
            public array $params = ['controller' => 'Users', 'action' => 'login', '_csrfToken' => 'csrf-value', 'pass' => ['1']];
            public function method() { return 'POST'; }
            public function scheme() { return 'https'; }
            public function host() { return 'example.test'; }
            public function here() { return '/users/login?next=/'; }
            public function clientIp() { return '10.0.0.1'; }
            public function referer() { throw new RuntimeException('no referer'); }
            public function header() { return ['Authorization' => 'Bearer abc', 'Cookie' => 'SID=1', 'Accept' => 'text/html']; }
            public function cookies() { return ['SID' => 'session-value']; }
            public function query() { return ['next' => '/']; }
            public function data() { return ['email' => 'a@b.c', 'password' => 'secret-value', 'user' => ['api_key' => 'k', 'name' => 'Ana']]; }
        };
    }

    public function testFramesStartAtTheThrowAndNameTheFunctionRunningInEach(): void {
        $exception = $this->_exception();
        $frames = (new DebugReport($exception))->frames($exception);

        // Frame 0: where it was thrown, inside _throw(), with its arguments
        $this->assertSame(__FILE__, $frames[0]['file']);
        $this->assertSame($exception->getLine(), $frames[0]['line']);
        $this->assertSame(self::class . '->_throw()', $frames[0]['call']);
        $this->assertSame("'visible'", $frames[0]['args'][0]);
        $this->assertSame(DebugReport::MASK, $frames[0]['args'][1], '#[\SensitiveParameter] stays hidden');
        $this->assertSame('app', $frames[0]['origin']);

        // Frame 1: the line in _exception() that called _throw()
        $this->assertSame(self::class . '->_exception()', $frames[1]['call']);
        $this->assertStringContainsString('$this->_throw(', $frames[1]['code'][array_search(true, array_column($frames[1]['code'], 'current'))]['code']);

        $this->assertSame(range(0, count($frames) - 1), array_column($frames, 'index'));
    }

    public function testExcerptMarksTheLineAndStopsAtTheEdges(): void {
        $report = new DebugReport(new RuntimeException());

        $excerpt = $report->excerpt(__FILE__, 2, 3);
        $this->assertSame([1, 2, 3, 4, 5], array_column($excerpt, 'number'));
        $this->assertSame([false, true, false, false, false], array_column($excerpt, 'current'));
        $this->assertSame('/**', $excerpt[1]['code']);

        $this->assertSame([], $report->excerpt(__FILE__, 100000));
        $this->assertSame([], $report->excerpt(__DIR__ . '/missing.php', 1));
        $this->assertSame([], $report->excerpt(null, null));
    }

    public function testArgumentsAreShort(): void {
        $report = new DebugReport(new RuntimeException());

        $this->assertSame("'" . str_repeat('a', 80) . "…'", $report->exportArgument(str_repeat('a', 100)));
        $this->assertSame("'a\\nb'", $report->exportArgument("a\nb"));
        $this->assertSame('array(2)', $report->exportArgument([1, 2]));
        $this->assertSame(RuntimeException::class, $report->exportArgument(new RuntimeException()));
        $this->assertSame('NULL', $report->exportArgument(null));
        $this->assertSame('12', $report->exportArgument(12));
    }

    public function testSqlOfADatabaseErrorIsFoundInTheCauses(): void {
        $query = new class {
            public function getSQL() { return 'SELECT * FROM users WHERE id = ?'; }
            public function getParams() { return [5, new RuntimeException()]; }
        };
        $database = new class ('Syntax error', $query) extends RuntimeException {
            public function __construct(string $message, private object $_query) { parent::__construct($message); }
            public function getQuery() { return $this->_query; }
        };
        $exception = new RuntimeException('Could not save', 0, $database);

        $sql = (new DebugReport($exception))->sql($exception);

        $this->assertSame('SELECT * FROM users WHERE id = ?', $sql['sql']);
        $this->assertSame([5, RuntimeException::class], $sql['params']);
        $this->assertNull((new DebugReport(new RuntimeException()))->sql(new RuntimeException()));
    }

    public function testSecretsAreMasked(): void {
        $report = new DebugReport(new RuntimeException(), $this->_request());

        $masked = $report->mask(['password' => 'x', 'Token' => 'y', 'user' => ['api_key' => 'z', 'name' => 'Ana'], 'list' => [1, 2]]);
        $this->assertSame(['password' => DebugReport::MASK, 'Token' => DebugReport::MASK, 'user' => ['api_key' => DebugReport::MASK, 'name' => 'Ana'], 'list' => [1, 2]], $masked);
        $this->assertSame(['a' => 'array(1)'], $report->mask(['a' => ['b' => 1]], 1), 'Deeper levels are only counted');

        $request = $report->request();
        $this->assertSame('POST', $request['method']);
        $this->assertSame('https://example.test/users/login?next=/', $request['url']);
        $this->assertSame('', $request['referer'], 'A method that fails does not break the report');
        $this->assertSame(['Accept' => 'text/html', 'Authorization' => DebugReport::MASK, 'Cookie' => DebugReport::MASK], $request['headers']);
        $this->assertSame(['SID' => DebugReport::MASK], $request['cookies']);
        $this->assertSame(DebugReport::MASK, $request['data']['password']);
        $this->assertSame(DebugReport::MASK, $request['data']['user']['api_key']);
        $this->assertSame('a@b.c', $request['data']['email']);

        $route = $report->route();
        $this->assertArrayNotHasKey('_csrfToken', $route);
        $this->assertSame('Users', $route['controller']);
    }

    public function testTextHasTheWholeStoryWithoutTheSecrets(): void {
        $exception = $this->_exception(new RuntimeException('Root cause'));
        $report = (new DebugReport($exception, $this->_request()))->toArray();

        $this->assertSame('Root cause', $report['previous'][0]['message']);
        $text = $report['text'];
        $this->assertStringStartsWith(RuntimeException::class . ": Bad <b>input</b>\nsecond line\nat ", $text);
        $this->assertStringContainsString("\nCaused by RuntimeException: Root cause\n", $text);
        $this->assertStringContainsString("\n#0 ", $text);
        $this->assertStringContainsString("->_throw('visible', " . DebugReport::MASK . ', RuntimeException)', $text);
        $this->assertMatchesRegularExpression('/^>\s*' . $exception->getLine() . ' \| /m', $text);
        $this->assertStringContainsString("\nRequest: POST https://example.test/users/login?next=/\n", $text);
        $this->assertStringContainsString("\nEnvironment:\nNataPHP: ", $text);
        foreach (['hunter2', 'secret-value', 'session-value', 'Bearer abc', 'csrf-value'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

/**
 * The debug layout with a child template, as the Renderer renders it.
 */
    private function _render(string $template, array $vars): string {
        Configure::write('Config', Configure::read('Config') ?? []);
        // Recompiles a template that changed (development turns compile_check on)
        Configure::write('development', true);
        $view = new Smarty();
        $view->layout('nata_layout_debug')->templatePath('Error');
        $view->set($vars + ['plugin' => null, 'url' => '/']);

        return $view->render($template);
    }

    public function testThePageShowsTheReportEscaped(): void {
        Configure::write('debug', true);
        $exception = $this->_exception(new RuntimeException('Root <cause>'));
        $html = $this->_render('exception', [
            'name' => 'Runtime',
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'error' => $exception,
            'trace' => nl2br($exception->getTraceAsString()),
            'debugReport' => (new DebugReport($exception, $this->_request()))->toArray(),
        ]);

        $this->assertStringContainsString('Bad &lt;b&gt;input&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>input</b>', $html);
        $this->assertStringContainsString('Root &lt;cause&gt;', $html);
        $this->assertStringContainsString('id="stack"', $html);
        $this->assertStringContainsString('class="ln cur"', $html);
        $this->assertStringContainsString('id="request"', $html);
        $this->assertStringContainsString('id="report-text"', $html);
        $this->assertStringNotContainsString('secret-value', $html);
        $this->assertStringNotContainsString('hunter2', $html);
        $this->assertStringNotContainsString('bootstrapcdn', $html, 'No assets from outside');
    }

    // Without the report (it could not be built) the page shows what it
    // showed before: message, file, line and trace
    public function testWithoutTheReportThePageShowsTheTrace(): void {
        Configure::write('debug', true);
        $exception = $this->_exception();
        $html = $this->_render('error', [
            'name' => 'Error',
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'error' => $exception,
            'trace' => nl2br($exception->getTraceAsString()),
            'debugReport' => null,
        ]);

        $this->assertStringContainsString('<h2>Error</h2>', $html);
        $this->assertStringContainsString('Bad &lt;b&gt;input&lt;/b&gt;<br />', $html);
        $this->assertStringContainsString('<code>' . htmlspecialchars(__FILE__) . '</code>', $html);
        $this->assertStringContainsString('#0 ', $html);
        $this->assertStringNotContainsString('id="stack"', $html);
    }

    // It used print_r(), which Smarty 5 does not allow: the page failed
    public function testMissingTemplatePageRenders(): void {
        Configure::write('debug', true);
        $exception = new RuntimeException('Template file "x" is missing.');
        $html = $this->_render('missing_template', [
            'name' => 'Missing Template',
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'error' => $exception,
            'trace' => '',
            'debugReport' => (new DebugReport($exception))->toArray(),
            'template_path' => 'Users',
            'layout' => 'default',
            'paths' => ['/app/templates/<x>/', '/core/templates/'],
            'template_file' => 'index.tpl',
            'defaultpath' => '/app/templates/',
        ]);

        $this->assertStringContainsString("/app/templates/&lt;x&gt;/\n/core/templates/", $html);
        $this->assertStringContainsString('<code>index.tpl</code>', $html);
    }

}
