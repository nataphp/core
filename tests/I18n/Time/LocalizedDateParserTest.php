<?php
/**
 * A localized date is the date of its locale, read whole and strictly: an
 * impossible date or one with something after it is no date, and a numeric
 * date is never read with another locale's order.
 */

namespace Nata\Test\I18n\Time;

use Nata\I18n\Time\LocalizedDateParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LocalizedDateParserTest extends TestCase {

    public static function dates(): array {
        return [
            'pt day first' => ['08/12/2026', 'pt_PT', '2026-12-08 00:00'],
            'pt one digit, short year' => ['8/12/26', 'pt_PT', '2026-12-08 00:00'],
            'pt with time' => ['08/12/2026 14:30', 'pt_PT', '2026-12-08 14:30'],
            'pt words' => ['16 de novembro de 2025', 'pt_PT', '2025-11-16 00:00'],
            'pt weekday' => ['terça, 18 de novembro de 2025', 'pt_PT', '2025-11-18 00:00'],
            'pt English words' => ['November 18, 2025', 'pt_PT', '2025-11-18 00:00'],
            'us month first' => ['08/12/2026', 'en_US', '2026-08-12 00:00'],
            'us with time' => ['08/12/2026 14:30', 'en_US', '2026-08-12 14:30'],
            'gb day first' => ['08/12/2026', 'en_GB', '2026-12-08 00:00'],
            'iso' => ['2026-12-08', 'pt_PT', '2026-12-08 00:00'],
            'pt impossible' => ['31/02/2026', 'pt_PT', null],
            'pt month 13' => ['02/13/2026', 'pt_PT', null],
            'us month 13, no rollover' => ['13/13/2026', 'en_US', null],
            'trailing text' => ['08/12/2026 xyz', 'pt_PT', null],
            'text' => ['soon', 'pt_PT', null],
            'iso impossible, no overflow' => ['2026-02-30', 'pt_PT', null],
        ];
    }

    #[DataProvider('dates')]
    public function testParse(string $input, string $locale, ?string $expected): void {
        $time = LocalizedDateParser::parseToTime($input, $locale, 'UTC');
        $this->assertSame($expected, $time?->format('Y-m-d H:i'));
    }

}
