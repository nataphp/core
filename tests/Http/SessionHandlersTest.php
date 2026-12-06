<?php
/**
 * NATAPHP – the session handlers match SessionHandlerInterface.
 */

namespace Nata\Test\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * gc() returned bool where SessionHandlerInterface::gc() returns int|false
 * (the number of sessions removed): loading Session\Database or Session\Cache
 * raised "Return type ... should either be compatible" on every request.
 */
class SessionHandlersTest extends TestCase {

    public static function handlers(): array {
        return [
            'Database' => ['Nata\\Http\\Session\\Database'],
            'Cache' => ['Nata\\Http\\Session\\Cache'],
        ];
    }

/**
 * The class is loaded in a new PHP process (here it may be loaded already),
 * with every error shown.
 */
    #[DataProvider('handlers')]
    public function testLoadsWithoutDeprecations(string $class): void {
        $autoload = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
        // No double quotes: escapeshellarg() on Windows turns them into spaces
        $code = 'require ' . var_export($autoload, true) . '; echo class_exists(' . var_export($class, true) . ') ? \'loaded\' : \'missing\';';
        $command = escapeshellarg(PHP_BINARY) . ' -d error_reporting=-1 -d display_errors=stdout -d xdebug.mode=off -r ' . escapeshellarg($code) . ' 2>&1';
        $output = (string)shell_exec($command);

        $this->assertSame('loaded', trim($output));
    }

    #[DataProvider('handlers')]
    public function testGcReturnsIntOrFalse(string $class): void {
        $this->assertSame('int|false', (string)(new \ReflectionMethod($class, 'gc'))->getReturnType());
    }

}
