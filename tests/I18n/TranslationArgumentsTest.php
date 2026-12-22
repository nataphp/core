<?php
/**
 * NATAPHP – the translation functions take their arguments as a list or one
 * by one, as documented: __('%s and %s', 'Rita', 'Rui') gave a ValueError.
 */

namespace Nata\Test\I18n;

use Nata\I18n\I18n;
use PHPUnit\Framework\TestCase;

class TranslationArgumentsTest extends TestCase {

    protected function setUp(): void {
        I18n::cacheEnabled(false);
        I18n::locale('en');
    }

    public function testLooseArgumentsAndAList(): void {
        $this->assertSame('Rita and Rui', __('%s and %s', 'Rita', 'Rui'));
        $this->assertSame('Rita and Rui', __('%s and %s', ['Rita', 'Rui']));
        $this->assertSame('Hello Rita', __('Hello %s', 'Rita'));
        $this->assertSame('Hello', __('Hello'));
    }

    public function testPlurals(): void {
        $this->assertSame('2 items of Rita', __n('%d item of %s', '%d items of %s', 2, 2, 'Rita'));
        $this->assertSame('1 item of Rita', __n('%d item of %s', '%d items of %s', 1, [1, 'Rita']));
        $this->assertSame('3 items', __n('%d item', '%d items', 3, 3));
    }

    public function testTheOtherFunctions(): void {
        $this->assertSame('Rita and Rui', __x('people', '%s and %s', 'Rita', 'Rui'));
        $this->assertSame('Rita and Rui', __d('default', '%s and %s', 'Rita', 'Rui'));
        $this->assertSame('Rita and Rui', __dx('default', 'people', '%s and %s', 'Rita', 'Rui'));
        $this->assertSame('2 of Rita and Rui', __xn('people', '%d of %s and %s', '%d of %s and %s', 2, 2, 'Rita', 'Rui'));
        $this->assertSame('2 of Rita and Rui', __dn('default', '%d of %s and %s', '%d of %s and %s', 2, 2, 'Rita', 'Rui'));
    }

}
