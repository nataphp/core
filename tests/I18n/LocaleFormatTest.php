<?php
/**
 * NATAPHP – numbers, money and dates in the active locale: "pt" is Portugal
 * for intl too (for ICU "pt" is Brazil).
 */

namespace Nata\Test\I18n;

use Nata\Core\Configure;
use Nata\I18n\Format;
use Nata\I18n\I18n;
use Nata\I18n\Time;
use Nata\View\Smarty\Plugins;
use PHPUnit\Framework\TestCase;
use Smarty\Smarty;

class LocaleFormatTest extends TestCase {

    protected function tearDown(): void {
        Configure::delete('I18n.currency');
        Configure::delete('I18n.intlLocales');
        I18n::locale('en');
    }

    private function _plain(string $text): string {
        return str_replace(["\u{a0}", "\u{202f}"], ' ', $text);
    }

    public function testIntlLocales(): void {
        $this->assertSame('pt_PT', I18n::intlLocale('pt'));
        $this->assertSame('pt_PT', I18n::intlLocale('pt-PT'));
        $this->assertSame('pt_BR', I18n::intlLocale('pt_BR'));
        $this->assertSame('en', I18n::intlLocale('en'));
        $this->assertSame('en_US', I18n::intlLocale('en-us'));
        Configure::write('I18n.intlLocales', ['en' => 'en_GB']);
        $this->assertSame('en_GB', I18n::intlLocale('en'));
    }

    public function testNumbersAndMoneyOfPortugal(): void {
        I18n::locale('pt');
        $this->assertSame('1 234 567,50 €', $this->_plain(Format::currency(1234567.5)));
        $this->assertSame('1 234,50', $this->_plain(Format::number(1234.5, ['decimals' => 2])));
        $this->assertSame('26%', $this->_plain(Format::percent(0.256)));

        I18n::locale('pt-BR');
        $this->assertSame('R$ 1.234,50', $this->_plain(Format::currency(1234.5, 'BRL')));

        I18n::locale('en');
        Configure::write('I18n.currency', 'USD');
        $this->assertSame('$1,234.50', Format::currency(1234.5));
    }

    public function testDatesOfPortugal(): void {
        I18n::locale('pt');
        $date = new Time('2026-12-22 10:00:00', 'Europe/Lisbon');
        $this->assertSame('22/12/26', $date->intlFormat('short,none'));
        I18n::locale('en');
        $this->assertSame('12/22/26', $date->intlFormat('short,none'), 'the time follows the locale');
    }

    public function testSmartyModifiers(): void {
        $smarty = new Smarty();
        Plugins::register($smarty);
        I18n::locale('pt');
        $smarty->assign(['a' => 1234.5, 'r' => 0.5, 'x' => '']);
        $out = $this->_plain($smarty->fetch('eval:{$a|currency}|{$a|number:1}|{$r|percent}|{$x|currency}'));
        $this->assertSame('1 234,50 €|1 234,5|50%|', $out);
    }

}
