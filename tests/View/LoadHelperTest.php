<?php
/**
 * NATAPHP-4 – loading helpers and components emits no dynamic-property deprecation.
 */

namespace Nata\Test\View;

use Nata\View\View;
use PHPUnit\Framework\TestCase;

/**
 * loadHelper() and Controller::loadComponent() set the object as a property
 * named after it (View::$Url, Controller::$Auth): deprecated in PHP 8.2.
 */
class LoadHelperTest extends TestCase {

    public function testLoadHelperEmitsNoDeprecation(): void {
        $deprecations = [];
        set_error_handler(function ($number, $message) use (&$deprecations) {
            $deprecations[] = $message;
            return true;
        }, E_DEPRECATED);
        try {
            (new View())->loadHelper('Url');
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $deprecations);
    }

}
