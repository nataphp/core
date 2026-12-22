<?php
/**
 * NATAPHP – generate_i18n_js: what goes into the JavaScript dictionary.
 */

namespace Nata\Test\I18n;

use Nata\Command\GenerateI18nJs;
use Nata\I18n\PluralForms;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class GenerateI18nJsMessagesTest extends TestCase {

    public function testUntranslatedMessagesAndInternalKeysAreLeftOut(): void {
        $command = (new ReflectionClass(GenerateI18nJs::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($command, '_toJsCategories');

        $categories = $method->invoke($command, ['LC_MESSAGES' => [
            'Yes' => 'Sim',
            'Empty' => '',
            'file' => 'ficheiro',
            'files' => ['ficheiro', 'ficheiros'],
            'none' => ['', ''],
            'msgctxt_menu' => ['Open' => 'Abrir', 'Close' => ''],
            '%plural-forms' => 'nplurals=2; plural=(n != 1);',
            '__file__' => '/x/default.po',
            '__lmf__' => 1,
            '_reversei18n' => ['Sim' => 'Yes'],
        ]]);

        $this->assertSame(['LC_MESSAGES' => [
            'Yes' => 'Sim',
            'file' => 'ficheiro',
            'files' => ['ficheiro', 'ficheiros'],
            'msgctxt_menu' => ['Open' => 'Abrir'],
        ]], $categories);
    }

    public function testThePluralRuleIsPlainJavaScript(): void {
        $rule = PluralForms::parse('nplurals=3; plural=n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2;');

        $this->assertMatchesRegularExpression('/^[n0-9 ()!=<>&|?:%+*\/-]+$/', $rule->expression);
        $this->assertSame('n % 10 == 1 && n % 100 != 11 ? 0 : n % 10 >= 2 && n % 10 <= 4 && ( n % 100 < 10 || n % 100 >= 20 ) ? 1 : 2', $rule->expression);
    }

}
