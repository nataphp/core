<?php
/**
 * A password never goes back into the page or the JSON; a field with only a
 * maximum length always says so (a counter, or the sentence without one);
 * a single select has no iOS optgroup.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Form;
use PHPUnit\Framework\TestCase;

class PasswordAndHintsTest extends TestCase {

    private $_themes;
    private $_development;

    protected function setUp(): void {
        $this->_themes = Configure::read('Form');
        $this->_development = Configure::read('development');
        Configure::write('development', true);
        Configure::write('Form.theme', 'nata');
    }

    protected function tearDown(): void {
        Configure::write('Form', $this->_themes);
        Configure::write('development', $this->_development);
    }

    private function _form(array $elements, ?array $submitted = null, ?array $model = null): Form {
        $form = new Form([
            'form' => 'test',
            'action' => '/test',
            'data' => $model,
            'submittedData' => $submitted === null ? [] : $submitted + ['other' => 'x'],
        ]);
        $form->elements()->loadAll($elements);
        return $form;
    }

    public function testARefusedPasswordIsNotWrittenBack(): void {
        $form = $this->_form([
            ['type' => 'email', 'name' => 'email', 'required' => true],
            ['type' => 'password', 'name' => 'password', 'minLength' => 30],
        ], ['email' => 'not an email', 'password' => 'secret secret']);

        $this->assertFalse($form->isValid());
        $html = $form->elements()->get('password')->render();
        $this->assertStringNotContainsString('secret', $html);
        $this->assertDoesNotMatchRegularExpression('~<input[^>]*type="password"[^>]*value=~', $html);
    }

    public function testAPasswordOfTheModelIsNotWritten(): void {
        $form = $this->_form([['type' => 'password', 'name' => 'password', 'autocomplete' => 'off']], null, ['password' => '$2y$10$hash']);
        $html = $form->elements()->get('password')->render(['attrs' => ['autocomplete' => 'off']]);

        $this->assertStringNotContainsString('hash', $html);
        $this->assertStringNotContainsString('value=', $html);
    }

    public function testThePasswordIsNotInTheJson(): void {
        $form = $this->_form([['type' => 'password', 'name' => 'password']], ['password' => 'secret secret']);
        $form->isValid();

        $this->assertNull($form->elements()->get('password')->toArray()['value']);
        $this->assertStringNotContainsString('secret', json_encode($form->elements()->get('password')->toArray()));
    }

    public function testTheShowPasswordButtonNeedsNoCssOfTheApp(): void {
        $html = $this->_form([['type' => 'password', 'name' => 'password']])->elements()->get('password')->control();

        $this->assertStringContainsString('aria-pressed="false"', $html);
        $this->assertStringContainsString('width="20" height="20"', $html);
        $this->assertStringContainsString('<span class="nata-form-hide-password-icon" hidden>', $html);
        $this->assertStringNotContainsString('size-5', $html);
        $this->assertStringContainsString(' relative nata-form-input-group"', $html, 'password.group');
    }

    public function testWithoutACounterAnOnlyMaximumFieldHasTheSentence(): void {
        Configure::write('Form.themes.quiet', ['extends' => 'nata', 'counter' => false]);
        $html = $this->_form([['type' => 'text', 'name' => 'title', 'maxLength' => 100]])->elements()->get('title')->render(['theme' => 'quiet']);

        $this->assertStringContainsString('Maximum length of 100 characters', $html);
        $this->assertStringNotContainsString('data-nata-counter-for', $html);
    }

    public function testWithACounterThereIsNoSentence(): void {
        $html = $this->_form([['type' => 'text', 'name' => 'title', 'maxLength' => 100]])->elements()->get('title')->render();

        $this->assertStringContainsString('data-nata-counter-for', $html);
        $this->assertStringNotContainsString('Maximum length', $html);
    }

    public function testTheSentenceIsNotAddedWhenTheDescriptionIsOff(): void {
        Configure::write('Form.themes.quiet', ['extends' => 'nata', 'counter' => false]);
        $form = $this->_form([
            ['type' => 'text', 'name' => 'title', 'maxLength' => 100, 'description' => false],
            ['type' => 'text', 'name' => 'name', 'maxLength' => 100],
        ]);

        $this->assertStringNotContainsString('Maximum length', $form->elements()->get('title')->render(['theme' => 'quiet']));
        $this->assertStringNotContainsString('Maximum length', $form->elements()->get('name')->render(['theme' => 'quiet', 'description' => false]));
    }

    public function testAThemeCanLeaveOutTheLengthSentences(): void {
        Configure::write('Form.themes.plain', ['extends' => 'nata', 'counter' => false, 'lengthHint' => false]);
        $form = $this->_form([
            ['type' => 'text', 'name' => 'name', 'maxLength' => 150],
            ['type' => 'text', 'name' => 'code', 'minLength' => 3],
            ['type' => 'text', 'name' => 'nick', 'minLength' => 3, 'description' => 'Your nickname'],
        ]);

        $this->assertStringNotContainsString('Maximum length', $form->elements()->get('name')->render(['theme' => 'plain']));
        $this->assertStringNotContainsString('Minimum length', $form->elements()->get('code')->render(['theme' => 'plain']));
        $this->assertStringContainsString('Your nickname', $form->elements()->get('nick')->render(['theme' => 'plain']), 'The app\'s description stays');
        $this->assertStringContainsString('Short', $form->elements()->get('code')->render(['theme' => 'plain', 'description' => 'Short']));
    }

    public function testLengthHintOffKeepsTheCounter(): void {
        Configure::write('Form.themes.counted', ['extends' => 'nata', 'lengthHint' => false]);
        $html = $this->_form([['type' => 'text', 'name' => 'title', 'maxLength' => 100]])->elements()->get('title')->render(['theme' => 'counted']);

        $this->assertStringContainsString('data-nata-counter-for', $html);
    }

    public function testOnlyAMultipleSelectHasTheIosOptgroup(): void {
        $form = $this->_form([
            ['type' => 'select', 'name' => 'one', 'options' => ['a' => 'A']],
            ['type' => 'select', 'name' => 'many', 'multiple' => true, 'options' => ['a' => 'A']],
        ]);

        $this->assertStringNotContainsString('<optgroup', $form->elements()->get('one')->control());
        $this->assertStringContainsString('<optgroup disabled hidden></optgroup>', $form->elements()->get('many')->control());
    }

}
