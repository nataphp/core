<?php
/**
 * NATAPHP-2 – the session works in memory on the command line.
 */

namespace Nata\Test\Http;

use Nata\Http\Session;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * start() called id('cli') before marking the session as started, and id()
 * calls start() while it is not started: infinite recursion.
 */
class SessionCliTest extends TestCase {

    // Separate process: before the fix this exhausts the memory or the stack
    #[RunInSeparateProcess]
    public function testSessionWorksInTheCli(): void {
        $session = new Session(['cookie' => 'test']);
        $session->write('a', 1);

        $this->assertSame(1, $session->read('a'));
    }

}
