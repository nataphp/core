<?php
/**
 * Request::header() called apache_request_headers(), which exists only under
 * Apache (and FPM): in the CLI (tests, console commands that build a Request)
 * reading any header was a fatal error. The apps had to stub the function.
 */

namespace Nata\Test\Http;

use PHPUnit\Framework\TestCase;

class RequestHeadersWithoutApacheTest extends TestCase {

    public function testHeadersComeFromServerWithoutApache(): void {
        // tests/bootstrap.php defines the function: run in a clean PHP process
        $root = str_replace('\\', '/', dirname(__DIR__, 2));
        $code = <<<PHP
            require '$root/vendor/autoload.php';
            if (function_exists('apache_request_headers')) { echo 'defined'; exit; }
            \$_SERVER['HTTP_X_CSRF_TOKEN'] = 'abc';
            \$request = (new ReflectionClass(Nata\Http\Request::class))->newInstanceWithoutConstructor();
            echo \$request->header('X-CSRF-Token');
            PHP;
        $base = tempnam(sys_get_temp_dir(), 'nata');
        $script = $base . '.php';
        file_put_contents($script, "<?php\n" . $code);
        try {
            $output = shell_exec('"' . PHP_BINARY . '" "' . $script . '" 2>&1');
        } finally {
            unlink($script);
            unlink($base);
        }

        $this->assertSame('abc', trim((string)$output));
    }

}
