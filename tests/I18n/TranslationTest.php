<?php
/**
 * NATAPHP – translations: plural rules from Plural-Forms, locale codes,
 * contexts in .po and .mo files, untranslated and fuzzy messages, reverse(),
 * format() and the Accept-Language order.
 */

namespace Nata\Test\I18n;

use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\Http\Request;
use Nata\I18n\I18n;
use Nata\I18n\L10n;
use Nata\I18n\PluralForms;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class TranslationTest extends TestCase {

/**
 * Locale root of the test, with one folder per language.
 *
 * @var string
 */
    private string $_root;

/**
 * Warnings raised during a test.
 *
 * @var list<string>
 */
    private array $_warnings = [];

    protected function setUp(): void {
        $this->_root = TMP . 'i18n-translation-' . getmypid() . DS;
        $this->_removeRoot();
        mkdir($this->_root, 0777, true);
        Configure::write('I18n.localeRoots', [$this->_root]);
        $this->_resetI18n();
        set_error_handler(function (int $code, string $message): bool {
            $this->_warnings[] = $message;
            return true;
        }, E_USER_WARNING | E_WARNING | E_DEPRECATED | E_USER_DEPRECATED);
    }

    protected function tearDown(): void {
        restore_error_handler();
        Configure::delete('I18n.localeRoots');
        $this->_resetI18n();
        $this->_removeRoot();
    }

/**
 * A new I18n singleton with nothing cached.
 *
 * @return void
 */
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

/**
 * Writes a .po file.
 *
 * @param string $folder Language folder.
 * @param string $body Messages.
 * @param string|null $pluralForms Plural-Forms header.
 * @param string $domain Domain.
 * @return void
 */
    private function _po(string $folder, string $body, ?string $pluralForms = null, string $domain = 'default'): void {
        @mkdir($this->_root . $folder, 0777, true);
        $header = "msgid \"\"\nmsgstr \"\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n";
        if ($pluralForms !== null) {
            $header .= '"Plural-Forms: ' . $pluralForms . "\\n\"\n";
        }
        file_put_contents($this->_root . $folder . DS . $domain . '.po', $header . "\n" . $body);
    }

/**
 * Writes a .mo file.
 *
 * @param string $folder Language folder.
 * @param array<string, string|list<string>> $messages Key (context "\x04" id, id "\0" plural) => translation(s).
 * @param string|null $pluralForms Plural-Forms header.
 * @return void
 */
    private function _mo(string $folder, array $messages, ?string $pluralForms = null): void {
        @mkdir($this->_root . $folder, 0777, true);
        $header = "Content-Type: text/plain; charset=UTF-8\n" . ($pluralForms !== null ? "Plural-Forms: $pluralForms\n" : '');
        $entries = ['' => $header];
        foreach ($messages as $key => $translation) {
            $entries[$key] = implode("\0", (array)$translation);
        }
        ksort($entries, SORT_STRING);

        $count = count($entries);
        $originals = 28;
        $translations = $originals + $count * 8;
        $data = $translations + $count * 8;
        $ids = '';
        $strings = '';
        $idTable = '';
        $stringTable = '';
        foreach (array_keys($entries) as $key) {
            $idTable .= pack('VV', strlen($key), $data + strlen($ids));
            $ids .= $key . "\0";
        }
        $stringsStart = $data + strlen($ids);
        foreach ($entries as $value) {
            $stringTable .= pack('VV', strlen($value), $stringsStart + strlen($strings));
            $strings .= $value . "\0";
        }
        $binary = pack('VVVVVVV', 0x950412de, 0, $count, $originals, $translations, 0, 0) . $idTable . $stringTable . $ids . $strings;
        file_put_contents($this->_root . $folder . DS . 'default.mo', $binary);
    }

    public function testPluralRules(): void {
        $english = PluralForms::parse(null);
        $this->assertSame([1, 0, 1, 1], array_map([$english, 'index'], [0, 1, 2, 5]));

        $brazilian = PluralForms::parse('nplurals=2; plural=(n > 1);');
        $this->assertSame([0, 0, 1], array_map([$brazilian, 'index'], [0, 1, 2]));

        $polish = PluralForms::parse('nplurals=3; plural=(n==1 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);');
        $this->assertSame([2, 0, 1, 2, 2, 1, 2], array_map([$polish, 'index'], [0, 1, 2, 5, 12, 22, 25]));

        $arabic = PluralForms::parse('nplurals=6; plural=(n==0 ? 0 : n==1 ? 1 : n==2 ? 2 : n%100>=3 && n%100<=10 ? 3 : n%100>=11 ? 4 : 5);');
        $this->assertSame([0, 1, 2, 3, 4, 5], array_map([$arabic, 'index'], [0, 1, 2, 3, 11, 100]));

        $this->assertSame(0, PluralForms::parse('nplurals=1; plural=0;')->index(7));
        $this->assertSame(1, $english->index('-3'), 'negative and string counts');
    }

    public function testAPluralRuleIsParsedNeverRun(): void {
        foreach (['nplurals=2; plural=system("id");', 'nplurals=2; plural=n !=;', 'nplurals=2; plural=($n);', 'plural=n!=1;'] as $header) {
            try {
                PluralForms::parse($header);
                $this->fail('accepted: ' . $header);
            } catch (InvalidArgumentException $exception) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('( n != 1 )', PluralForms::parse('nplurals=2; plural=(n!=1);')->expression);
    }

    public function testThePluralFormsOfThePoFileAreUsed(): void {
        $this->_po('pt_br', "msgid \"%d item\"\nmsgid_plural \"%d items\"\nmsgstr[0] \"%d item\"\nmsgstr[1] \"%d itens\"\n", 'nplurals=2; plural=(n > 1);');
        I18n::locale('pt-br');

        $this->assertSame('0 item', __n('%d item', '%d items', 0, 0));
        $this->assertSame('1 item', __n('%d item', '%d items', 1, 1));
        $this->assertSame('3 itens', __n('%d item', '%d items', 3, 3));
    }

    public function testThreePluralForms(): void {
        $this->_po('pol', "msgid \"file\"\nmsgid_plural \"files\"\nmsgstr[0] \"plik\"\nmsgstr[1] \"pliki\"\nmsgstr[2] \"plików\"\n", 'nplurals=3; plural=(n==1 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);');
        I18n::locale('pl');

        $this->assertSame(['plik', 'pliki', 'plików'], [__n('file', 'files', 1), __n('file', 'files', 3), __n('file', 'files', 5)]);
    }

    public function testThePluralFormsOfTheMoFileAreUsed(): void {
        $this->_mo('pt_br', ["%d item\0%d items" => ['%d item', '%d itens']], 'nplurals=2; plural=(n > 1);');
        I18n::locale('pt-br');

        $this->assertSame('0 item', __n('%d item', '%d items', 0, 0));
        $this->assertSame('2 itens', __n('%d item', '%d items', 2, 2));
    }

    public function testWithoutAHeaderTheEnglishRule(): void {
        $this->_po('por', "msgid \"%d item\"\nmsgid_plural \"%d items\"\nmsgstr[0] \"%d artigo\"\nmsgstr[1] \"%d artigos\"\n");
        I18n::locale('pt');

        $this->assertSame('0 artigos', __n('%d item', '%d items', 0, 0));
        $this->assertSame('1 artigo', __n('%d item', '%d items', 1, 1));
    }

    public function testLocaleCodes(): void {
        foreach (['pt' => 'pt', 'pt-PT' => 'pt', 'pt_PT' => 'pt', 'PT' => 'pt', 'por' => 'pt', 'pt-pt' => 'pt', 'pt_BR' => 'pt-br', 'pt-BR' => 'pt-br', 'EN_us' => 'en-us', 'en-ZZ' => 'en', 'xx' => null, '' => null] as $code => $expected) {
            $this->assertSame($expected, L10n::resolve($code), $code);
        }

        I18n::defaultLocale('pt');
        foreach (['pt-PT' => 'pt', 'pt_PT' => 'pt', 'pt_BR' => 'pt-br', 'xx' => 'pt'] as $code => $expected) {
            I18n::locale($code);
            $this->assertSame($expected, I18n::locale(), $code);
        }
    }

    public function testFoldersNamedByCodeOrGettextName(): void {
        $this->_po('pt', "msgid \"Hello\"\nmsgstr \"Olá\"\n");
        $this->_po('pt_BR', "msgid \"Hello\"\nmsgstr \"Oi\"\n");

        I18n::locale('pt-PT');
        $this->assertSame('Olá', __('Hello'));
        I18n::locale('pt_BR');
        $this->assertSame('Oi', __('Hello'));
    }

    public function testAvailableSkipsFoldersThatAreNoLanguage(): void {
        mkdir($this->_root . 'por');
        mkdir($this->_root . 'pt_BR');
        mkdir($this->_root . 'backup');

        $available = array_keys(I18n::available());
        sort($available);
        $this->assertSame(['en', 'pt', 'pt-br'], $available);
        $this->assertTrue(I18n::isAvailable('pt_BR'));
        $this->assertTrue(I18n::isAvailable('pt-PT'));
        $this->assertFalse(I18n::isAvailable('backup'));
    }

    public function testClearRebuildsTheAvailableList(): void {
        mkdir($this->_root . 'por');
        $this->assertArrayHasKey('pt', I18n::available());

        I18n::clear();
        $this->assertArrayHasKey('pt', I18n::available());
    }

    public function testContextsAreTheSameInPoAndMo(): void {
        $this->_po('por', "msgid \"Save\"\nmsgstr \"Guardar\"\n\nmsgctxt \"menu\"\nmsgid \"Open\"\nmsgstr \"Abrir menu\"\n");
        $this->_mo('pt_br', ['Save' => 'Salvar', "menu\x04Open" => 'Abrir o menu']);

        I18n::locale('pt');
        $this->assertSame(['Guardar', 'Guardar', 'Abrir menu', 'Open'], [__('Save'), __x('button', 'Save'), __x('menu', 'Open'), __('Open')]);

        I18n::locale('pt-br');
        $this->assertSame(['Salvar', 'Salvar', 'Abrir o menu', 'Open'], [__('Save'), __x('button', 'Save'), __x('menu', 'Open'), __('Open')]);
    }

    public function testUntranslatedAndFuzzyShowTheSource(): void {
        $this->_po('por', "msgid \"Empty\"\nmsgstr \"\"\n\n#, fuzzy\nmsgid \"Guess\"\nmsgstr \"Palpite\"\n\nmsgid \"Yes\"\nmsgstr \"Sim\"\n");
        I18n::locale('pt');

        $this->assertSame(['Empty', 'Guess', 'Sim'], [__('Empty'), __('Guess'), __('Yes')]);
        $messages = I18n::domains()['default']['pt']['LC_MESSAGES'];
        $this->assertArrayNotHasKey('Empty', $messages);
        $this->assertArrayNotHasKey('Guess', $messages);
    }

    public function testMoreThanTenPluralForms(): void {
        $forms = '';
        for ($i = 0; $i < 12; $i++) {
            $forms .= "msgstr[$i] \"form $i\"\n";
        }
        $this->_po('por', "msgid \"one\"\nmsgid_plural \"many\"\n" . $forms, 'nplurals=12; plural=(n < 12 ? n : 11);');
        I18n::locale('pt');

        $this->assertSame('form 11', __n('one', 'many', 11));
    }

    public function testATranslatedSingularWithoutItsPluralRaisesNothing(): void {
        $this->_po('por', "msgid \"Item\"\nmsgstr \"Artigo\"\n");
        I18n::locale('pt');

        $this->assertSame('Items', __n('Item', 'Items', 2));
        $this->assertSame([], $this->_warnings);
    }

    public function testReverse(): void {
        $this->_po('por', "msgid \"Save\"\nmsgstr \"Guardar\"\n");
        I18n::locale('pt');

        $this->assertSame('Save', I18n::reverse('Guardar'));
        $this->assertSame('Abrir', I18n::reverse('Abrir'));
        $this->assertSame('Guardar', I18n::reverse('Guardar', null, null, I18n::LC_MESSAGES, 'de'), 'a language without files');
        $this->assertSame([], $this->_warnings);
    }

    public function testZeroIsTranslated(): void {
        $this->_po('por', "msgid \"0\"\nmsgstr \"zero\"\n");
        I18n::locale('pt');

        $this->assertSame('zero', __('0'));
        $this->assertSame('', __(''));
    }

    public function testFormatDoesNotBreakOnABadTranslation(): void {
        I18n::locale('en');

        $this->assertSame('Done: %d of 100%', I18n::format('Done: %d of 100%', [1]));
        $this->assertSame('%s and %s', I18n::format('%s and %s', ['one']));
        $this->assertSame('2 of 3', I18n::format('%d of %d', [2, 3]));
        $this->assertCount(2, $this->_warnings);
    }

    public function testAcceptLanguageOrder(): void {
        $request = new class extends Request {

            public string $acceptLanguage = '';

            public function __construct() {
            }

            public function header($name = null) {
                return strtolower((string)$name) === 'accept-language' ? $this->acceptLanguage : null;
            }
        };

        foreach ([
            'pt-PT, en;q=0.8' => ['pt-pt', 'en'],
            'en;q=0.5, pt_BR;q=0.9, fr' => ['fr', 'pt-br', 'en'],
            'de;q=0, *;q=0.1, es' => ['es'],
            ' , ;q=1, it' => ['it'],
            '' => [],
        ] as $header => $expected) {
            $request->acceptLanguage = $header;
            $this->assertSame($expected, $request->acceptLanguage(), $header);
        }
        $request->acceptLanguage = 'pt-PT, en;q=0.8';
        $this->assertTrue($request->acceptLanguage('pt_PT'));
        $this->assertFalse($request->acceptLanguage('q=0.8'));
    }

}
