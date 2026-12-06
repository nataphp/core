<?php
/**
 * NATAPHP-21 – the views of the form elements were built with
 * compileCheck(false): in development an edited element template kept
 * rendering its old compiled version until the Smarty cache was cleared.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Form;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class FormViewCompileCheckTest extends TestCase {

    private $_development;

    protected function setUp(): void {
        $this->_development = Configure::read('development');
    }

    protected function tearDown(): void {
        Configure::write('development', $this->_development);
    }

    private function _compileCheck(): bool {
        $form = new Form(['form' => 'test', 'submittedData' => []]);
        $form->elements()->loadAll([['type' => 'text', 'name' => 'title', 'label' => 'Title']]);
        $method = new ReflectionMethod($form->elements()->get('title'), '_getView');
        $method->setAccessible(true);

        return (bool)$method->invoke($form->elements()->get('title'))->compileCheck();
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
