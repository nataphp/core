<?php
/**
 * NATAPHP – choosing the language of a request (the Locale middleware,
 * I18n::locales(), withLocale()) and the order catalogues are read in
 * (region over language, app over plugin and core).
 */

namespace Nata\Test\I18n;

use Nata\Core\Configure;
use Nata\Http\Middleware\Cache;
use Nata\Http\Middleware\Locale;
use Nata\Http\MiddlewareQueue;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server\MiddlewareInterface;
use Nata\I18n\I18n;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;
use RuntimeException;

class LocaleSelectionTest extends TestCase {

    private string $_root;

    protected function setUp(): void {
        $this->_root = TMP . 'i18n-locale-selection-' . getmypid() . DS;
        $this->_removeRoot();
        mkdir($this->_root, 0777, true);
        Configure::write('I18n.localeRoots', [$this->_root]);
        $this->_resetI18n();
    }

    protected function tearDown(): void {
        Configure::delete('I18n.localeRoots');
        Configure::delete('I18n.locales');
        $this->_resetI18n();
        $this->_removeRoot();
    }

    private function _resetI18n(): void {
        (new ReflectionProperty(I18n::class, '_instance'))->setValue(null, null);
        I18n::clear();
        I18n::cacheEnabled(false);
    }

    private function _removeRoot(): void {
        if (!is_dir($this->_root)) {
            return;
        }
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->_root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->_root);
    }

    private function _po(string $folder, string $body, string $domain = 'default'): void {
        @mkdir($this->_root . $folder, 0777, true);
        file_put_contents($this->_root . $folder . DS . $domain . '.po', "msgid \"\"\nmsgstr \"\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n\n" . $body);
    }

/**
 * A request with these query, cookies, Accept-Language and route language.
 */
    private function _request(array $query = [], array $cookies = [], string $acceptLanguage = '', ?string $language = null): Request {
        $request = new class extends Request {

            public array $fakeQuery = [];
            public array $fakeCookies = [];
            public string $fakeAcceptLanguage = '';

            public function __construct() {
            }

            public function header($name = null) {
                return strtolower((string)$name) === 'accept-language' ? $this->fakeAcceptLanguage : null;
            }

            public function query(?string $name = null) {
                return $name === null ? $this->fakeQuery : ($this->fakeQuery[$name] ?? null);
            }

            public function cookies(?string $name = null) {
                return $name === null ? $this->fakeCookies : ($this->fakeCookies[$name] ?? null);
            }

            public function is($type, ...$args) {
                return false;
            }

            public function getHost() {
                return 'example.com';
            }

            public function here($base = true) {
                return '/';
            }

            public function data($name = null, ...$args) {
                return [];
            }
        };
        $request->fakeQuery = $query;
        $request->fakeCookies = $cookies;
        $request->fakeAcceptLanguage = $acceptLanguage;
        if ($language !== null) {
            $request->params['language'] = $language;
        }
        return $request;
    }

/**
 * Runs the middleware with an action that records the locale it saw.
 *
 * @return array{0: \Nata\Http\Response, 1: string|null}
 */
    private function _run(Request $request, array $options = [], ?callable $action = null): array {
        $seen = null;
        $last = new class($seen, $action) implements MiddlewareInterface {

            public function __construct(private &$seen, private $action) {
            }

            public function process(Request $request, Response $response, Runner $next) {
                $this->seen = I18n::locale();
                if ($this->action) {
                    ($this->action)();
                }
                return $response;
            }
        };
        $response = (new Runner())->run(new MiddlewareQueue([new Locale($options), $last]), $request, new Response());
        return [$response, $seen];
    }

    public function testTheOrderOfTheSources(): void {
        Configure::write('I18n.locales', ['pt', 'en', 'pt-BR']);
        $options = ['query' => 'lang'];

        $this->assertSame('pt-br', $this->_run($this->_request(['lang' => 'en'], ['locale' => 'en'], 'en', 'pt_BR'), $options)[1], 'the route wins');
        $this->assertSame('en', $this->_run($this->_request(['lang' => 'en'], ['locale' => 'pt'], 'pt'), $options)[1], 'then the query');
        $this->assertSame('pt', $this->_run($this->_request([], ['locale' => 'pt-PT'], 'en'), $options)[1], 'then the cookie');
        $this->assertSame('pt', $this->_run($this->_request([], [], 'fr, pt-PT;q=0.9, en;q=0.8'), $options)[1], 'then Accept-Language');
        $this->assertSame('en', $this->_run($this->_request(['lang' => 'de'], ['locale' => 'xx'], 'de'), $options)[1], 'else the default locale');
    }

    public function testAChoiceFromTheQueryIsKeptInTheCookie(): void {
        Configure::write('I18n.locales', ['pt', 'en']);

        [$response] = $this->_run($this->_request(['lang' => 'pt']), ['query' => 'lang']);
        $this->assertSame('pt', $response->cookie('locale')['value']);

        [$response] = $this->_run($this->_request(['lang' => 'pt']));
        $this->assertNull($response->cookie('locale'), 'no query option: the parameter is ignored');
    }

    public function testTheResponseSaysItsLanguage(): void {
        Configure::write('I18n.locales', ['pt', 'en']);

        [$response] = $this->_run($this->_request([], [], 'pt-PT'));
        $this->assertSame('pt', $response->header('Content-Language'));
        $this->assertSame('Accept-Language', $response->header('Vary'));

        [$response] = $this->_run($this->_request([], ['locale' => 'pt']), [], fn() => I18n::locale('en'));
        $this->assertSame('en', $response->header('Content-Language'), 'the locale when the action ends');
        $this->assertNull($response->header('Vary'), 'the header did not choose it');
    }

    public function testLocalesComeFromConfigureOrTheFolders(): void {
        mkdir($this->_root . 'por');
        mkdir($this->_root . 'deu');
        $this->assertEqualsCanonicalizing(['en', 'pt', 'de'], I18n::locales());

        Configure::write('I18n.locales', ['pt-PT', 'EN', 'xx']);
        $this->assertSame(['pt', 'en'], I18n::locales());
    }

    public function testWithLocaleRestoresTheLocale(): void {
        $this->_po('por', "msgid \"Hello\"\nmsgstr \"Olá\"\n");
        I18n::locale('en');

        $this->assertSame('Olá', I18n::withLocale('pt', fn() => __('Hello')));
        $this->assertSame('en', I18n::locale());

        try {
            I18n::withLocale('pt', function () {
                throw new RuntimeException('failed');
            });
        } catch (RuntimeException $exception) {
        }
        $this->assertSame('en', I18n::locale(), 'also when the callback throws');
        $this->assertSame('Hello', __('Hello'));
    }

    public function testARegionFallsBackToItsLanguagePerMessage(): void {
        $this->_po('por', "msgid \"Hello\"\nmsgstr \"Olá\"\n\nmsgid \"Bus\"\nmsgstr \"Autocarro\"\n");
        $this->_po('pt_br', "msgid \"Bus\"\nmsgstr \"Ônibus\"\n");
        I18n::locale('pt-br');

        $this->assertSame(['Ônibus', 'Olá'], [__('Bus'), __('Hello')]);
    }

    public function testTheCoreCatalogueIsUnderTheApplications(): void {
        $core = I18n::corePath();
        $this->assertDirectoryExists($core . 'por');
        $this->_po('por', "msgid \"Yes\"\nmsgstr \"Pois sim\"\n");
        I18n::locale('pt');

        $this->assertSame('Pois sim', __('Yes'), 'the application wins');
        $this->assertSame('Tem de ser um número.', __('Must be a number.'), 'the core translates its own messages');
    }


    public function testThePageCacheKeyHasTheLanguageChosen(): void {
        Configure::write('I18n.locales', ['pt', 'en']);
        $key = fn(Request $request) => (new ReflectionMethod(Cache::class, '_getKey'))->invoke(new Cache(), $request);

        $pt = $this->_request([], ['locale' => 'pt'], 'en');
        $en = $this->_request([], ['locale' => 'en'], 'en');
        $this->assertSame($key($pt), $key($en), 'without the Locale middleware, only Accept-Language');

        $this->_run($pt);
        $this->_run($en);
        $this->assertSame('pt', $pt->params['_locale']);
        $this->assertNotSame($key($pt), $key($en), 'a page chosen in pt by its cookie is not served to an en one');
    }
}
