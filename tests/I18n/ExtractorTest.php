<?php
/**
 * NATAPHP – i18n_extract: the messages of PHP code and Smarty templates.
 */

namespace Nata\Test\I18n;

use Nata\I18n\Extractor;
use PHPUnit\Framework\TestCase;

class ExtractorTest extends TestCase {

    public function testPhpCalls(): void {
        $code = <<<'PHP'
<?php
echo __('Hello');
echo __("Line\none");
echo __n('%d file', '%d files', $n, $n);
echo __x('menu', 'Open');
echo __d('shop', 'Cart');
echo __dxn('shop', 'cart', '%d item', '%d items', 2);
echo __('Joined ' . 'text');
echo __($variable);
echo __('With %s', 'argument');
$object->__('Not this');
function __mine() {}
echo __('Hello');
PHP;
        $messages = (new Extractor())->scanPhp($code, 'src/X.php')->messages();

        $this->assertSame(['Hello', "Line\none", '%d file', "menu\x04Open", 'Joined text', 'With %s'], array_keys($messages['default']));
        $this->assertSame('%d files', $messages['default']['%d file']['plural']);
        $this->assertSame(['src/X.php:2', 'src/X.php:13'], $messages['default']['Hello']['references']);
        $this->assertSame(['Cart', "cart\x04%d item"], array_keys($messages['shop']));
        $this->assertSame('%d items', $messages['shop']["cart\x04%d item"]['plural']);
    }

    public function testSmartyTemplates(): void {
        $template = <<<'TPL'
<h1>{'Welcome'|__}</h1>
{'%s order'|__n:'%s orders':$count:$count}
{'Open'|__x:'menu'}
{'Cart'|__d:'shop'}
{"It's"|__|escape}
{t msg='Sign in' context='form'}
{__n singular='%d day' plural='%d days' count=$n}
{$name|__}
TPL;
        $messages = (new Extractor())->scanSmarty($template, 'templates/x.tpl')->messages();

        $this->assertSame(['Welcome', '%s order', "menu\x04Open", "It's", "form\x04Sign in", '%d day'], array_keys($messages['default']));
        $this->assertSame('%s orders', $messages['default']['%s order']['plural']);
        $this->assertSame(['templates/x.tpl:2'], $messages['default']['%s order']['references']);
        $this->assertSame(['Cart'], array_keys($messages['shop']));
    }

    public function testPotAndUpdate(): void {
        $extractor = (new Extractor())->scanPhp("<?php __('Hello'); __n('%d file', '%d files', 1); __x('menu', 'Say \"hi\"');", 'a.php');

        $pot = $extractor->pot();
        $this->assertStringContainsString("#: a.php:1\nmsgid \"Hello\"\nmsgstr \"\"", $pot);
        $this->assertStringContainsString("#, php-format\nmsgid \"%d file\"\nmsgid_plural \"%d files\"\nmsgstr[0] \"\"\nmsgstr[1] \"\"", $pot);
        $this->assertStringContainsString("msgctxt \"menu\"\nmsgid \"Say \\\"hi\\\"\"", $pot);

        $po = "msgid \"\"\nmsgstr \"\"\n\n#, fuzzy\nmsgid \"Hello\"\nmsgstr \"Olá\"\n";
        [$updated, $added] = $extractor->update($po);
        $this->assertSame(2, $added);
        $this->assertStringStartsWith($po, $updated . "\n", 'what the .po had is kept');
        $this->assertSame(['Hello' => true, '%d file' => true, "menu\x04Say \"hi\"" => true], Extractor::keys($updated));
        $this->assertSame(0, $extractor->update($updated)[1], 'nothing to add the second time');
    }

}
