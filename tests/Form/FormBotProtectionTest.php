<?php
/**
 * NATAPHP – Form::botProtection(): the Honeypot printed with the form and
 * checked by isValid().
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\FormRegistry;
use Nata\Form\Honeypot;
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
 * Turn the protection on for every form, with the fake clock.
 *
 * @param bool|string $enabled Configure value of `enabled`.
 * @param array $options More options.
 * @return void
 */
    protected function _protect($enabled = true, array $options = []): void {
        Configure::write('Form.botProtection', $options + ['enabled' => $enabled, 'clock' => fn () => $this->_now]);
    }

/**
 * A request, with a session where someone is (or not) signed in.
 *
 * @param array|null $data POST data (null: a GET without data).
 * @param bool $signedIn Whether Auth.User is in the session.
 * @return \Nata\Http\Request
 */
    protected function _request(?array $data = null, bool $signedIn = false): Request {
        $_SERVER['REQUEST_METHOD'] = $data === null ? 'GET' : 'POST';
        $request = new class('/t', false) extends Request {
            public bool $signedIn = false;
            public function getSession() {
                $signedIn = $this->signedIn;
                return new class($signedIn) {
                    public function __construct(private bool $signedIn) {}
                    public function check($key) { return $this->signedIn && $key === 'Auth.User'; }
                    public function read($key) { return null; }
                    public function write($key, $value) {}
                    public function delete($key) {}
                };
            }
        };
        $request->signedIn = $signedIn;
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
        $form = new Form($config + ['form' => 'f', 'action' => '/t']);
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
            $form = new Form(['id' => 'u', 'action' => '/t']);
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
        $this->assertStringContainsString('<div aria-hidden="true"', $html);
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
 * A form's own option overrides Configure's.
 *
 * @return void
 */
    public function testTheFormsOptionWins(): void {
        $this->_protect();
        $form = $this->_form($this->_request(['f' => ['name' => 'Ana']]), ['botProtection' => false]);
        $this->assertFalse($form->botProtection());
        $this->assertTrue($form->isValid());

        // An array: on, merged over Configure's (the clock stays)
        $form = $this->_submit(['name' => 'Ana'], [], 10, ['botProtection' => ['minSeconds' => 30]]);
        $this->assertSame(Honeypot::REASON_TOO_FAST, $form->trapReason());

        Configure::delete('Form.botProtection');
        $form = $this->_form($this->_request(), ['botProtection' => true]);
        $this->assertIsArray($form->botProtection());
        $this->assertSame($form, $form->botProtection(false));
        $this->assertFalse($form->botProtection());
    }

/**
 * 'guests': on for visitors, off for someone signed in.
 *
 * @return void
 */
    public function testGuests(): void {
        $this->_protect('guests');
        $this->assertIsArray($this->_form($this->_request())->botProtection());

        $form = $this->_form($this->_request(['f' => ['name' => 'Ana']], true));
        $this->assertFalse($form->botProtection());
        $this->assertStringNotContainsString('_hp', $this->_shown($this->_form($this->_request(null, true))));
        $this->assertTrue($form->isValid());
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

}
