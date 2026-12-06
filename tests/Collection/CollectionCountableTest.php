<?php
/**
 * NATAPHP-24 – Collection had count() but did not implement Countable:
 * count($result) was a TypeError.
 */

namespace Nata\Test\Collection;

use Countable;
use Nata\Collection\Collection;
use PHPUnit\Framework\TestCase;

class CollectionCountableTest extends TestCase {

    public function testCountWorksOnACollection(): void {
        $collection = new Collection(['a' => 1, 'b' => 2, 'c' => 3]);

        $this->assertInstanceOf(Countable::class, $collection);
        $this->assertCount(3, $collection);
        $this->assertSame(3, count($collection));
        $this->assertSame(0, count(new Collection([])));
        $this->assertSame(2, count((new Collection([1, 2, 3]))->filter(fn ($value) => $value > 1)));
    }

}
