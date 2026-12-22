<?php
/**
 * NATAPHP-22 – the translations of a domain were cached without looking at
 * the .po file: an edited translation showed only after the cache was
 * cleared. The cache now keeps the file and its date, and is discarded when
 * the file changes or is gone.
 */

namespace Nata\Test\I18n;

use Nata\I18n\I18n;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class TranslationCacheTest extends TestCase {

    private const FILE = __DIR__ . '/../test_app/locale_cache/messages';

    private function _call(string $method, ...$args) {
        $reflection = new ReflectionMethod(I18n::class, $method);
        $reflection->setAccessible(true);

        return $reflection->isStatic() ? $reflection->invoke(null, ...$args) : $reflection->invoke($reflection->getDeclaringClass()->newInstanceWithoutConstructor(), ...$args);
    }

    public function testTheFileAndItsDateAreKept(): void {
        $translations = $this->_call('_loadTranslations', self::FILE);

        $this->assertSame('Olá', $translations['Hello'] ?? $translations['msgctxt_']['Hello'] ?? null);
        $this->assertSame(realpath(self::FILE . '.po'), realpath($translations['__file__']));
        $this->assertSame(filemtime(self::FILE . '.po'), $translations['__lmf__']);
    }

    public function testTheCacheIsDiscardedWhenTheFileChanges(): void {
        $file = self::FILE . '.po';
        $cached = ['LC_MESSAGES' => ['Hello' => 'Olá', '__file__' => $file, '__lmf__' => filemtime($file)]];

        $this->assertSame($cached, $this->_call('_fresh', $cached));

        $cached['LC_MESSAGES']['__lmf__'] = filemtime($file) - 60;
        $this->assertFalse($this->_call('_fresh', $cached), 'the file changed after it was cached');

        $cached['LC_MESSAGES']['__file__'] = self::FILE . '.missing.po';
        $this->assertFalse($this->_call('_fresh', $cached), 'the file is gone');

        $this->assertFalse($this->_call('_fresh', false), 'nothing in the cache');
        $this->assertFalse($this->_call('_fresh', ['LC_MESSAGES' => []]), 'a domain without files is looked for again: a .po may have been added');
    }

}
