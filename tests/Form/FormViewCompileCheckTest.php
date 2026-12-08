<?php
/**
 * NATAPHP-21 – the views of the form elements were built with
 * compileCheck(false): in development an edited element template kept
 * rendering its old compiled version until the Smarty cache was cleared.
 * Since 3.0 one view renders every theme template (Renderer::view()).
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Renderer;
use PHPUnit\Framework\TestCase;

class FormViewCompileCheckTest extends TestCase {

    private $_development;

    protected function setUp(): void {
        $this->_development = Configure::read('development');
    }

    protected function tearDown(): void {
        Configure::write('development', $this->_development);
        Renderer::reset();
    }

    private function _compileCheck(): bool {
        Renderer::reset();

        return (bool)Renderer::view()->compileCheck();
    }

    public function testOnInDevelopment(): void {
        Configure::write('development', true);
        $this->assertTrue($this->_compileCheck());
    }

    public function testOffInProduction(): void {
        Configure::write('development', false);
        $this->assertFalse($this->_compileCheck());
    }

}
