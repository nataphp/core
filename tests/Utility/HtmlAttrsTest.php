<?php
/**
 * NATAPHP – Html::attrs() escapes attribute values.
 */

namespace Nata\Test\Utility;

use Nata\Utility\Html;
use PHPUnit\Framework\TestCase;

/**
 * attrs() only switched the delimiter to ' when a value had a ", so a value with
 * both quotes left the attribute: XSS through a hidden field's posted value or an
 * uploaded file's name in data-files.
 */
class HtmlAttrsTest extends TestCase {

    public function testValueWithBothQuotesStaysInTheAttribute(): void {
        $html = Html::attrs(['value' => "x\" ' onfocus='alert(1)' autofocus='", 'name' => 'ref']);

        $this->assertSame('value="x&quot; &#039; onfocus=&#039;alert(1)&#039; autofocus=&#039;" name="ref"', $html);
    }

    public function testJsonInDataAttribute(): void {
        $html = Html::attrs(['data' => ['files' => [['name' => "x' onmouseover='alert(1)' y='"]]]]);

        $this->assertStringNotContainsString("'", $html);
        $this->assertSame('data-files="[{&quot;name&quot;:&quot;x&#039; onmouseover=&#039;alert(1)&#039; y=&#039;&quot;}]"', $html);
    }

    public function testTagsAndAmpersands(): void {
        $this->assertSame('title="&lt;b&gt;Tom &amp; Jerry&lt;/b&gt;"', Html::attrs('title', '<b>Tom & Jerry</b>'));
    }

    public function testEscapedValueIsNotEscapedTwice(): void {
        $this->assertSame('value="Tom &amp; Jerry &quot;x&quot;"', Html::attrs('value', 'Tom &amp; Jerry &quot;x&quot;'));
    }

    public function testPlainValuesAreUnchanged(): void {
        $this->assertSame('class="a b" id="x-y" multiple="multiple" data-n="5"', Html::attrs(['class' => ['a', 'b'], 'id' => ['x', 'y'], 'multiple' => true, 'data' => ['n' => 5]]));
    }

}
