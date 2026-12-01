<?php
/**
 * NATAPHP-5 – Response::file() leaves the caller's output buffers alone.
 */

namespace Nata\Test\Http;

use Nata\Http\Response;
use PHPUnit\Framework\TestCase;

/**
 * file() closed the topmost output buffer while preparing the response, not
 * when sending it, so a caller's own ob_start() was lost.
 */
class ResponseFileBufferTest extends TestCase {

    public function testFileDoesNotCloseTheCallersBuffers(): void {
        $file = tempnam(sys_get_temp_dir(), 'nata');
        file_put_contents($file, 'conteúdo');
        $level = ob_get_level();
        ob_start();
        try {
            (new Response())->file($file);
            $after = ob_get_level();
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            unlink($file);
        }

        $this->assertSame($level + 1, $after);
    }

}
