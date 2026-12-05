<?php
/**
 * NATAPHP – Hash::filter() without a deprecated callable.
 */

namespace Nata\Test\Utility;

use Nata\Utility\Hash;
use PHPUnit\Framework\TestCase;

/**
 * The default callback was ['self', '_filter']: a callable naming self is
 * deprecated since PHP 8.2 (and goes away in a later version).
 */
class HashFilterTest extends TestCase {

    public function testDefaultFilterRaisesNoDeprecation(): void {
        $deprecations = [];
        set_error_handler(function ($number, $message) use (&$deprecations) {
            $deprecations[] = $message;
            return true;
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            $filtered = Hash::filter(['a' => 0, 'b' => '0', 'c' => '', 'd' => null, 'e' => ['f' => false, 'g' => 'x'], 'h' => []]);
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $deprecations);
        $this->assertSame(['a' => 0, 'b' => '0', 'e' => ['g' => 'x']], $filtered);
    }

    public function testCustomCallback(): void {
        $this->assertSame([1 => 2], Hash::filter([1, 2, 3], fn ($value) => $value === 2));
    }

}
