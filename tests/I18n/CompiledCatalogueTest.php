<?php
/**
 * NATAPHP – catalogues compiled to PHP files (read with include, kept by
 * OPcache), and compiled again when a .po changes.
 */

namespace Nata\Test\I18n;

use Nata\Core\Configure;
use Nata\I18n\I18n;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class CompiledCatalogueTest extends TestCase {

    private string $_root;

    protected function setUp(): void {
        $this->_root = TMP . 'i18n-compiled-' . getmypid() . DS;
        @mkdir($this->_root . 'locales' . DS . 'por', 0777, true);
        Configure::write('I18n.localeRoots', [$this->_root . 'locales']);
        Configure::write('I18n.compiledPath', $this->_root . 'compiled');
        @mkdir($this->_root . 'public', 0777, true);
        Configure::write('I18n.javascriptPath', $this->_root . 'public');
        $this->_reset();
        I18n::cacheEnabled(true);
    }

    protected function tearDown(): void {
        Configure::delete('I18n.localeRoots');
        Configure::delete('I18n.compiledPath');
        Configure::delete('I18n.javascriptPath');
        $this->_reset();
        I18n::cacheEnabled(false);
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->_root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->_root);
    }

    private function _reset(): void {
        (new ReflectionProperty(I18n::class, '_instance'))->setValue(null, null);
        I18n::clear();
    }

    private function _po(string $translation): string {
        $file = $this->_root . 'locales' . DS . 'por' . DS . 'default.po';
        file_put_contents($file, "msgid \"Hello\"\nmsgstr \"$translation\"\n");
        return $file;
    }

    public function testTheCatalogueIsCompiledAndReadBack(): void {
        $this->_po('Olá');
        I18n::locale('pt');
        $this->assertSame('Olá', __('Hello'));

        $compiled = $this->_root . 'compiled' . DS . 'default_pt.php';
        $this->assertFileExists($compiled);
        $data = include $compiled;
        $this->assertSame('Olá', $data['LC_MESSAGES']['Hello']);

        // A new request reads the compiled file, not the .po.
        $this->_reset();
        I18n::cacheEnabled(true);
        I18n::locale('pt');
        $file = $this->_root . 'locales' . DS . 'por' . DS . 'default.po';
        $modified = filemtime($file);
        file_put_contents($file, "msgid \"Hello\"\nmsgstr \"Viva\"\n");
        touch($file, $modified);
        clearstatcache();
        $this->assertSame('Olá', __('Hello'), 'from the compiled file');
    }

    public function testTheBrowserDictionaryIsWrittenWithTheCompiledCatalogue(): void {
        $this->_po('Olá');
        I18n::locale('pt');
        $this->assertSame('Olá', __('Hello'));

        $js = (string)@file_get_contents($this->_root . 'public' . DS . 'pt.js');
        $this->assertStringContainsString('"Hello":"Olá"', $js);
        $this->assertStringContainsString("['%plural']=function(n){return Number(", $js);
        $versions = json_decode((string)file_get_contents($this->_root . 'public' . DS . 'languages.json'), true);
        $this->assertSame(['pt'], array_keys($versions));

        // A missing dictionary is written again, without the .po changing.
        unlink($this->_root . 'public' . DS . 'pt.js');
        $this->_reset();
        I18n::cacheEnabled(true);
        I18n::locale('pt');
        __('Hello');
        $this->assertFileExists($this->_root . 'public' . DS . 'pt.js');
    }

    public function testNoFolderNoDictionary(): void {
        rmdir($this->_root . 'public');
        $this->_po('Olá');
        I18n::locale('pt');
        $this->assertSame('Olá', __('Hello'));
        $this->assertDirectoryDoesNotExist($this->_root . 'public');
    }

    public function testAChangedPoIsCompiledAgain(): void {
        $file = $this->_po('Olá');
        I18n::locale('pt');
        $this->assertSame('Olá', __('Hello'));

        $this->_reset();
        I18n::cacheEnabled(true);
        $this->_po('Viva');
        touch($file, time() + 5);
        clearstatcache();
        I18n::locale('pt');
        $this->assertSame('Viva', __('Hello'));
    }

}
