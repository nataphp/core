<?php
/**
 * NATAPHP – Utility\Set compiles on PHP 8.
 */

namespace Nata\Test\Utility;

use Nata\Utility\Set;
use PHPUnit\Framework\TestCase;

/**
 * Set::matches() read a character with $expected{0}, a syntax PHP 8 removed:
 * the file did not compile, so any use of Set was a fatal error.
 */
class SetTest extends TestCase {

    public function testMatchesWithRegularExpression(): void {
        $data = ['name' => 'Joana', 'age' => 30];

        $this->assertSame(1, Set::matches(['name=/^Jo/'], $data));
        $this->assertSame(0, Set::matches(['name=/^Rui/'], $data));
    }

    public function testMatchesWithValue(): void {
        $data = ['name' => 'Joana', 'age' => 30];

        $this->assertTrue(Set::matches(['age=30'], $data));
        $this->assertFalse(Set::matches(['age=31'], $data));
    }

}
