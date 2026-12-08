<?php
/**
 * Every element type loads, builds and renders, in both core themes, empty
 * and with a value, without a PHP warning, notice or deprecation.
 *
 * The first net under the element reference (docs/form/elements/): a type
 * that cannot be used at all fails here.
 */

namespace Nata\Test\Form;

use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Form\OptionRegistry;
use Nata\Form\Renderer;
use Nata\Form\Theme;
use Nata\Test\Form\Support\KnownIssues;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ElementSmokeTest extends TestCase {

    use KnownIssues;

    private $_theme;
    private $_valueAsKey;

    protected function setUp(): void {
        $this->_theme = Configure::read('Form.theme');
        $this->_valueAsKey = OptionRegistry::valueAsKey();
        OptionRegistry::valueAsKey(true);
    }

    protected function tearDown(): void {
        Configure::write('Form.theme', $this->_theme);
        Theme::reset();
        OptionRegistry::valueAsKey($this->_valueAsKey);
    }

/**
 * Each element type: its configuration (beyond name and element), a value
 * for the model, and the known bug that stops it, if any.
 *
 * @return array<string, array{0: array, 1: mixed, 2: ?string}>
 */
    public static function elements(): array {
        $options = ['a' => 'Option A', 'b' => 'Option B'];
        return [
            'autocomplete' => [['options' => $options], 'a', null],
            'checkbox' => [['options' => $options], ['a'], null],
            'checkbox single' => [['element' => 'checkbox', 'multiple' => false, 'options' => [1 => 'Yes']], 1, null],
            'chosen' => [['options' => $options], 'a', null],
            'color' => [[], '#336699', null],
            'country' => [[], 'PT', null],
            'date' => [[], '2026-12-08', null],
            'datetime' => [[], '2026-12-08 14:30', null],
            'datetimelocal' => [[], '2026-12-08 14:30', null],
            'decimal' => [['decimals' => 2], 12.5, null],
            'editor' => [[], '<p>Hello</p>', null],
            'email' => [[], 'ana@example.com', null],
            'fiscalId' => [[], '123456789', null],
            'gender' => [[], 'female', null],
            'hidden' => [[], 'x', null],
            'htmlTag' => [['tag' => 'p', 'text' => 'Hello'], null, 'FORM-1'],
            'input' => [[], 'text', null],
            'language' => [[], 'pt', 'FORM-2'],
            'location' => [[], '38.72,-9.14', null],
            'month' => [[], '2026-12', null],
            'name' => [[], 'Ana Silva', null],
            'number' => [[], 42, null],
            'password' => [[], null, null],
            'phone' => [[], '912345678', null],
            'postal' => [['country' => 'pt'], '1000-001', null],
            'radio' => [['options' => $options], 'b', null],
            'range' => [['min' => 0, 'max' => 10], 5, null],
            'rating' => [[], 4, null],
            'search' => [[], 'query', null],
            'select' => [['options' => $options], 'b', null],
            'select multiple' => [['element' => 'select', 'multiple' => true, 'options' => $options], ['a', 'b'], null],
            'staticText' => [[], 'Read only', null],
            'text' => [[], 'Hello', null],
            'textarea' => [[], "Line 1\nLine 2", null],
            'time' => [[], '14:30', null],
            'timezone' => [[], 'Europe/Lisbon', null],
            'upload' => [['maxSize' => '2MB'], null, null],
            'url' => [[], 'https://example.com', null],
            'week' => [[], '2026-W50', null],
            'year' => [[], 2026, null],
            'yesno' => [[], true, null],
        ];
    }

/**
 * Cases: every element × theme × empty or with a value.
 */
    public static function renders(): array {
        $cases = [];
        foreach (self::elements() as $key => [$config, $value, $issue]) {
            foreach (['nata', 'daisyui'] as $theme) {
                $cases["$key, $theme, empty"] = [$key, $config, null, $theme, $issue];
                if ($value !== null) {
                    $cases["$key, $theme, with a value"] = [$key, $config, $value, $theme, $issue];
                }
            }
        }
        return $cases;
    }

/**
 * Every element class loads: in a separate PHP, because a class that does
 * not compile (an incompatible signature) is a fatal error no test survives.
 */
    public static function classes(): array {
        $cases = [];
        foreach (glob(dirname(__DIR__, 2) . '/src/Form/Element/*.php') as $file) {
            $class = basename($file, '.php');
            $cases[$class] = [$class, $class === 'HtmlTag' ? 'FORM-1' : null];
        }
        return $cases;
    }

    #[DataProvider('classes')]
    public function testTheClassLoads(string $class, ?string $issue): void {
        $this->_known($issue, function () use ($class) {
            $root = dirname(__DIR__, 2);
            $code = sprintf(
                'require %s; exit(class_exists(%s) ? 0 : 3);',
                var_export($root . '/vendor/autoload.php', true),
                var_export('Nata\\Form\\Element\\' . $class, true)
            );
            exec(escapeshellarg(PHP_BINARY) . ' -d display_errors=stderr -r ' . escapeshellarg($code) . ' 2>&1', $output, $status);
            $this->assertSame(0, $status, "Nata\\Form\\Element\\$class does not load:\n" . implode("\n", $output));
        });
    }

    #[DataProvider('renders')]
    public function testTheElementRenders(string $key, array $config, $value, string $theme, ?string $issue): void {
        if ($issue === 'FORM-1') {
            // Loading the class is a fatal error that would end the whole run;
            // testTheClassLoads() fails once it loads, and this case comes back
            $this->markTestIncomplete($issue . ': ' . self::$_issues[$issue]);
        }
        $this->_known($issue, function () use ($key, $config, $value, $theme) {
            Configure::write('Form.theme', $theme);
            Theme::reset();

            $element = $config + ['element' => $key, 'name' => 'x', 'label' => 'Field'];
            $form = new Form(['form' => 'f', 'action' => '/t', 'data' => ['x' => $value], 'submittedData' => []]);
            $form->elements()->loadAll([$element]);

            $field = $form->elements()->get('x');
            $this->assertInstanceOf(
                'Nata\\Form\\Element\\' . ucfirst($element['element']),
                $field,
                'The element key resolves to its own class'
            );

            $html = Renderer::field($field);
            if ($element['element'] === 'hidden') {
                // No wrapper, label or error box: the control alone
                $this->assertMatchesRegularExpression('/^<input id="f-x" name="f\[x\]" type="hidden"/', $html);
                return;
            }
            $this->assertStringContainsString('form-group', $html);
            $this->assertStringContainsString('f-x-error', $html, 'The error box is there for AJAX answers');
        });
    }

}
