<?php
/**
 * NATAPHP – Form::botProtection(): the Honeypot printed with the form and
 * checked by isValid().
 */

namespace Nata\Test\Form;

use Nata\Cache\Cache;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\FormRegistry;
use Nata\Form\Honeypot;
use Nata\Form\ProofOfWork;
use Nata\Form\Renderer;
use Nata\Http\Request;
use Nata\View\Helper\Form as FormHelper;
use Nata\View\View;
use PHPUnit\Framework\TestCase;

class FormBotProtectionTest extends TestCase {

/**
 * Current time of the fake clock.
 *
 * @var int
 */
    protected int $_now = 1_800_000_000;

/**
 * $_SERVER before the test.
 *
 * @var array
 */
    protected array $_server;

/**
 * The botProtection option _form() gives the forms (null: none).
 *
 * @var bool|string|null
 */
    protected $_switch = null;

/**
 * Configuration of a form test, a salt and the fake clock.
 *
 * @return void
 */
    protected function setUp(): void {
        $this->_server = $_SERVER;
        Configure::write('App', ['base' => '', 'baseUrl' => false, 'dir' => 'src', 'webroot' => 'public', 'encoding' => 'UTF-8']);
        Configure::write('Session', ['defaults' => 'php', 'cookie' => 'test']);
        Configure::write('Security.salt', 'test-salt');
        Configure::delete('Form.botProtection');
        FormRegistry::clear();
    }

/**
 * Leave nothing behind.
 *
 * @return void
 */
    protected function tearDown(): void {
        $_SERVER = $this->_server;
        Configure::delete('Form.botProtection');
        Configure::delete('Security.salt');
        FormRegistry::clear();
    }

/**
 * Turn the protection on for the forms of _form(), with the app's default
 * options in Configure (the fake clock among them).
 *
 * @param bool|string $enabled The forms' botProtection option.
 * @param array $options Default options (Configure).
 * @return void
 */
    protected function _protect($enabled = true, array $options = []): void {
        $this->_switch = $enabled;
        Configure::write('Form.botProtection', $options + ['clock' => fn () => $this->_now]);
    }

/**
 * A request, with an empty session.
 *
 * @param array|null $data POST data (null: a GET without data).
 * @return \Nata\Http\Request
 */
    protected function _request(?array $data = null): Request {
        $_SERVER['REQUEST_METHOD'] = $data === null ? 'GET' : 'POST';
        $request = new class('/t', false) extends Request {
            public function getSession() {
                return new class {
                    public function check($key) { return false; }
                    public function read($key) { return null; }
                    public function write($key, $value) {}
                    public function delete($key) {}
                };
            }
        };
        if ($data !== null) {
            $request->data($data);
        }
        return $request;
    }

/**
 * A form "f" with a required name.
 *
 * @param \Nata\Http\Request $request Request.
 * @param array $config Form configuration.
 * @return \Nata\Form\Form
 */
    protected function _form(Request $request, array $config = []): Form {
        $form = new Form($config + ['form' => 'f', 'action' => '/t', 'botProtection' => $this->_switch]);
        $form->request($request);
        $form->elements()->loadAll([['element' => 'text', 'name' => 'name', 'required' => true]]);
        return $form;
    }

/**
 * The form shown through the helper: {Form->open} … {Form->close}.
 *
 * @param \Nata\Form\Form $form Form.
 * @return string HTML.
 */
    protected function _shown(Form $form): string {
        $helper = new FormHelper(new View());
        return $helper->open(['form' => $form]) . $helper->close();
    }

/**
 * The trap's name and the token of a form shown.
 *
 * @param string $html HTML of the form.
 * @return array{0: string, 1: string} [trap name, token]
 */
    protected function _trap(string $html): array {
        $this->assertMatchesRegularExpression('/<input type="text" id="[^"]+" name="([a-z_]+)" value="" tabindex="-1" autocomplete="off">/', $html);
        preg_match('/<input type="text" id="[^"]+" name="([a-z_]+)"/', $html, $name);
        preg_match('/name="_hp" value="([^"]+)"/', $html, $token);
        return [$name[1], $token[1]];
    }

/**
 * The data a person posts back, some seconds after the form was shown.
 *
 * @param array $fields Form fields.
 * @param array $extra More top-level data (trap overrides).
 * @param int $seconds Seconds after showing.
 * @return \Nata\Form\Form The form of the submission.
 */
    protected function _submit(array $fields, array $extra = [], int $seconds = 10, array $config = []): Form {
        [$name, $token] = $this->_trap($this->_shown($this->_form($this->_request(), $config)));
        $this->_now += $seconds;
        return $this->_form($this->_request(array_merge(['f' => $fields, $name => '', '_hp' => $token], $extra)), $config);
    }

/**
 * The trap never takes the name of a field the form posts at the top level
 * (a form without a name), so a person filling "url" is not caught.
 *
 * @return void
 */
    public function testTheTrapAvoidsTheFormsFields(): void {
        $this->_protect();
        $taken = ['website', 'homepage', 'url', 'web_address', 'site_url', 'blog', 'portfolio_url'];
        $build = function (Request $request) use ($taken): Form {
            $form = new Form(['id' => 'u', 'action' => '/t', 'botProtection' => true]);
            $form->request($request);
            $form->elements()->loadAll(array_map(fn ($name) => ['element' => 'text', 'name' => $name], $taken));
            return $form;
        };
        for ($i = 0; $i < 10; $i++) {
            [$name] = $this->_trap($this->_shown($build($this->_request())));
            $this->assertSame('link', $name);
        }

        [, $token] = $this->_trap($this->_shown($build($this->_request())));
        $this->_now += 10;
        $form = $build($this->_request(array_fill_keys($taken, 'https://ana.pt') + ['link' => '', '_hp' => $token]));
        $this->assertFalse($form->isTrapped());
    }

/**
 * Off by default: no trap, and a submission is validated as before.
 *
 * @return void
 */
    public function testOffByDefault(): void {
        $form = $this->_form($this->_request());
        $this->assertFalse($form->botProtection());
        $this->assertStringNotContainsString('_hp', $this->_shown($form));

        $form = $this->_form($this->_request(['f' => ['name' => 'Ana']]));
        $this->assertTrue($form->isValid());
        $this->assertFalse($form->isTrapped());
    }

/**
 * A person passes; the trap is hidden from the keyboard and screen readers
 * and its name is one of BOT_TRAP_NAMES.
 *
 * @return void
 */
    public function testAPersonPasses(): void {
        $this->_protect();
        $html = $this->_shown($this->_form($this->_request()));
        [$name] = $this->_trap($html);
        $this->assertContains($name, Form::BOT_TRAP_NAMES);
        $this->assertStringContainsString('<div class="nata-hp" aria-hidden="true"', $html);
        $this->assertStringContainsString('id="form-', $html);

        $form = $this->_submit(['name' => 'Ana']);
        $this->assertTrue($form->isValid());
        $this->assertFalse($form->isTrapped());
        $this->assertNull($form->trapReason());
        $this->assertSame('Ana', $form->elements()->get('name')->value());
    }

/**
 * Each kind of bot: caught, not valid, no error (a bot shown an error retries
 * and studies the trap), no field validated.
 *
 * @return void
 */
    public function testBotsAreNotValid(): void {
        $this->_protect();
        $cases = [
            Honeypot::REASON_FILLED => fn () => $this->_submit(['name' => ''], ['website' => 'x', 'homepage' => 'x', 'url' => 'x', 'web_address' => 'x', 'site_url' => 'x', 'blog' => 'x', 'portfolio_url' => 'x', 'link' => 'x']),
            Honeypot::REASON_TOKEN => fn () => $this->_submit(['name' => ''], ['_hp' => '1800000000.0.' . str_repeat('a', 64)]),
            Honeypot::REASON_TOO_FAST => fn () => $this->_submit(['name' => ''], [], 1),
        ];
        foreach ($cases as $reason => $submit) {
            $form = $submit();
            $this->assertFalse($form->isValid(), $reason);
            $this->assertTrue($form->isTrapped(), $reason);
            $this->assertSame($reason, $form->trapReason());
            $this->assertNull($form->error(), 'No error to give the trap away');
            $this->assertEmpty($form->elements()->get('name')->error(), 'The required name is not validated');
        }

        // Without the trap field, or without anything of the protection
        $form = $this->_form($this->_request(['f' => ['name' => 'Ana'], '_hp' => '1']));
        $this->assertTrue($form->isTrapped());
        $form = $this->_form($this->_request(['f' => ['name' => 'Ana']]));
        $this->assertSame(Honeypot::REASON_TOKEN, $form->trapReason());
    }

/**
 * The trap must be posted: a script that sends only the token is a bot.
 *
 * @return void
 */
    public function testAMissingTrapIsABot(): void {
        $this->_protect();
        [, $token] = $this->_trap($this->_shown($this->_form($this->_request())));
        $this->_now += 10;
        $form = $this->_form($this->_request(['f' => ['name' => 'Ana'], '_hp' => $token]));
        $this->assertSame(Honeypot::REASON_MISSING, $form->trapReason());
    }

/**
 * The switch is the form's: Configure only holds default options, and turns
 * no form on; a form's array is merged over them.
 *
 * @return void
 */
    public function testTheSwitchIsTheForms(): void {
        $this->_protect(null, ['enabled' => true, 'minSeconds' => 30]);
        $form = $this->_form($this->_request(['f' => ['name' => 'Ana']]));
        $this->assertFalse($form->botProtection(), 'Configure turns no form on');
        $this->assertTrue($form->isValid());

        // On in the form, with Configure's defaults; an array is merged over them
        $this->assertSame(Honeypot::REASON_TOO_FAST, $this->_submit(['name' => 'Ana'], [], 10, ['botProtection' => true])->trapReason());
        $this->assertNull($this->_submit(['name' => 'Ana'], [], 10, ['botProtection' => ['minSeconds' => 5]])->trapReason());

        Configure::write('Form.botProtection', true);
        try {
            $this->_form($this->_request(), ['botProtection' => true])->botProtection();
            $this->fail('Configure cannot be the switch');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('each form', $exception->getMessage());
        }

        Configure::delete('Form.botProtection');
        $form = $this->_form($this->_request(), ['botProtection' => true]);
        $this->assertIsArray($form->botProtection());
        $this->assertSame($form, $form->botProtection(false));
        $this->assertFalse($form->botProtection());
    }

/**
 * 'guests' and `sessionKey` were removed in 3.6: each way of giving them
 * throws and says what to do.
 *
 * @return void
 */
    public function testGuestsWasRemoved(): void {
        $cases = [
            'option' => fn () => $this->_form($this->_request(), ['botProtection' => 'guests'])->botProtection(),
            'setter' => fn () => $this->_form($this->_request())->botProtection('guests'),
            'enabled' => fn () => $this->_form($this->_request())->botProtection(['enabled' => 'guests']),
            'sessionKey' => fn () => $this->_form($this->_request())->botProtection(['sessionKey' => 'Auth.User']),
            'Configure' => function () {
                Configure::write('Form.botProtection', ['sessionKey' => 'Auth.User']);
                return $this->_form($this->_request(), ['botProtection' => true])->botProtection();
            },
        ];
        foreach ($cases as $case => $call) {
            try {
                $call();
                $this->fail("$case: expected a FormException");
            } catch (\FormException $exception) {
                $this->assertStringContainsString('botProtection(!$this->Auth->user())', $exception->getMessage(), $case);
            }
        }
    }

/**
 * The trap's box is hidden by the class nata-hp (nata.form.css) and by the
 * theme's `botTrap` classes, for a page whose Content-Security-Policy blocks
 * the inline style.
 *
 * @return void
 */
    public function testTheTrapBoxHasTheThemeClass(): void {
        $this->_protect();
        Configure::write('Form.themes.site', ['extends' => 'nata', 'classes' => ['botTrap' => 'trap']]);
        Renderer::reset();
        $helper = new FormHelper(new View());
        $form = $this->_form($this->_request());
        $html = $helper->open(['form' => $form, 'theme' => 'site']) . $helper->close();

        $this->assertStringContainsString('<div class="nata-hp trap" aria-hidden="true" style="position:absolute;', $html);
        Configure::delete('Form.themes.site');
    }

/**
 * {Form->all} (render()) and {Form->close} print the trap once.
 *
 * @return void
 */
    public function testTheTrapIsPrintedOnce(): void {
        $this->_protect();
        $helper = new FormHelper(new View());
        $form = $this->_form($this->_request());
        $html = $helper->open(['form' => $form]) . $form->render() . $helper->close();
        $this->assertSame(1, substr_count($html, 'name="_hp"'));
    }

/**
 * Signals of a script, never a verdict by themselves.
 *
 * @return void
 */
    public function testSignals(): void {
        $this->_protect();
        unset($_SERVER['HTTP_ACCEPT_LANGUAGE'], $_SERVER['HTTP_SEC_FETCH_MODE']);
        $_SERVER['HTTP_USER_AGENT'] = 'python-requests/2.32';
        $form = $this->_submit(['name' => 'Ana']);
        $this->assertSame(['http_library', 'no_accept_language', 'no_sec_fetch'], $form->botSignals());
        $this->assertTrue($form->isValid(), 'Signals alone do not refuse');

        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/140.0';
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'pt-PT,pt;q=0.9';
        $_SERVER['HTTP_SEC_FETCH_MODE'] = 'navigate';
        $this->assertSame([], $this->_form($this->_request())->botSignals());
    }

/**
 * A cache for the stronger layers (replay, pow, rateLimit), emptied.
 *
 * @return void
 */
    protected function _cache(): void {
        $path = TMP . 'cache' . DS . 'form_bot_test' . DS;
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }
        if (Cache::settings('form_bot_test') === null) {
            Cache::config('form_bot_test', ['engine' => 'File', 'path' => $path, 'duration' => '+1 day', 'prefix' => 'fbt_']);
        }
        Cache::clear(false, 'form_bot_test');
    }

/**
 * What a browser posts back for a form shown: the trap, the time and the
 * challenge (solved, when it asks for work).
 *
 * @param array $config Form configuration.
 * @param bool $solve Whether to do the work.
 * @return array Top-level data.
 */
    protected function _shownData(array $config = [], bool $solve = true): array {
        $html = $this->_shown($this->_form($this->_request(), $config));
        [$name, $token] = $this->_trap($html);
        $data = [$name => '', '_hp' => $token];
        if (preg_match('/name="_bp" value="([^"]+)"(?: data-nata-pow="(\d+)")?/', $html, $bp)) {
            $data['_bp'] = isset($bp[2]) && $solve ? ProofOfWorkTest::solve($bp[1], (int)$bp[2]) : $bp[1];
        }
        return $data;
    }

/**
 * Replay: a form shown and sent once cannot be sent again; a submission
 * with an error spends nothing, so the person fixes it and sends again.
 *
 * @return void
 */
    public function testReplay(): void {
        $this->_cache();
        $this->_protect(true, ['replay' => true, 'cache' => 'form_bot_test']);
        $shown = $this->_shownData();
        $this->assertArrayHasKey('_bp', $shown);
        $this->_now += 10;

        $form = $this->_form($this->_request(['f' => ['name' => '']] + $shown));
        $this->assertFalse($form->isTrapped());
        $this->assertFalse($form->isValid(), 'The name is missing');

        $form = $this->_form($this->_request(['f' => ['name' => 'Ana']] + $shown));
        $this->assertTrue($form->isValid(), 'Fixed and sent again');

        $form = $this->_form($this->_request(['f' => ['name' => 'Ana']] + $shown));
        $this->assertTrue($form->isTrapped());
        $this->assertSame(Form::TRAP_REPLAY, $form->trapReason());
        $this->assertFalse($form->isValid());

        // Without the id, or a forged one
        unset($shown['_bp']);
        $this->assertSame(Honeypot::REASON_TOKEN, $this->_form($this->_request(['f' => ['name' => 'Ana']] + $shown))->trapReason());
    }

/**
 * Proof of work: the form asks for it, a submission without it (no
 * JavaScript) is caught, one with it passes, once.
 *
 * @return void
 */
    public function testProofOfWork(): void {
        $this->_cache();
        $this->_protect(true, ['pow' => 8, 'cache' => 'form_bot_test']);
        $html = $this->_shown($this->_form($this->_request()));
        $this->assertStringContainsString('data-nata-pow="8" data-nata-wait="3"', $html);
        $this->assertMatchesRegularExpression('#<script src="[^"]*/nata/nata\.pow\.min\.js" defer></script>#', $html, 'The script that does the work');
        $this->assertStringNotContainsString('nata.pow.min.js', $this->_shown($this->_form($this->_request(), ['botProtection' => ['script' => false]])));

        $unsolved = $this->_shownData([], false);
        $solved = $this->_shownData();
        $this->_now += 10;
        $form = $this->_form($this->_request(['f' => ['name' => 'Ana']] + $unsolved));
        $this->assertSame(ProofOfWork::REASON_POW, $form->trapReason());

        $this->assertTrue($this->_form($this->_request(['f' => ['name' => 'Ana']] + $solved))->isValid());
        $this->assertSame(Form::TRAP_REPLAY, $this->_form($this->_request(['f' => ['name' => 'Ana']] + $solved))->trapReason());

        // true is 16 bits
        $this->_protect(true, ['pow' => true, 'cache' => 'form_bot_test']);
        $this->assertStringContainsString('data-nata-pow="16" data-nata-wait="3"', $this->_shown($this->_form($this->_request())));
    }

/**
 * Rate limit: valid submissions per IP and form; the ones with errors do not
 * count, and another IP has its own.
 *
 * @return void
 */
    public function testRateLimit(): void {
        $this->_cache();
        $this->_protect(true, ['rateLimit' => [2, 3600], 'cache' => 'form_bot_test']);
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        $send = function (string $name): Form {
            $shown = $this->_shownData();
            $this->_now += 10;
            $form = $this->_form($this->_request(['f' => ['name' => $name]] + $shown));
            $form->isValid();
            return $form;
        };

        $this->assertFalse($send('')->isTrapped());
        $this->assertTrue($send('Ana')->isValid());
        $this->assertTrue($send('Rui')->isValid());
        $this->assertSame(Form::TRAP_RATE_LIMIT, $send('Eva')->trapReason());

        $_SERVER['REMOTE_ADDR'] = '203.0.113.8';
        $this->assertTrue($send('Eva')->isValid());

        // An hour later, the first IP again
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        $this->_now += 3600;
        $this->assertTrue($send('Eva')->isValid());
    }

/**
 * The stronger layers need their cache.
 *
 * @return void
 */
    public function testTheStrongerLayersNeedTheCache(): void {
        $this->_protect(true, ['replay' => true, 'cache' => 'no_such_cache']);
        $shown = $this->_shownData();
        $this->_now += 10;
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('no_such_cache');
        $this->_form($this->_request(['f' => ['name' => 'Ana']] + $shown))->isTrapped();
    }
}
