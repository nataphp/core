# Decimal (`'element' => 'decimal'`)

Class `Nata\Form\Element\Decimal`, extends [`Number`](number.md). A number
with a fractional part. It is typed, parsed and rendered exactly like
`number`, with the same locale separators and `data-*` attributes. Only its
validation differs: the value must be a decimal number, and **`min` and
`max` are not checked**. The model gets a `float`, or an `int` when
`decimals` is `0` and a whole number was typed, which is then refused (see
Validation).

In most cases [`number`](number.md) with `decimals` is the better choice: it
accepts fractions and also checks `min` and `max`.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Measurement extends Form {

    public function initialize() {
        $this->add([
            'name' => 'ratio',
            'element' => 'decimal',
            'label' => __('Ratio'),
            'decimals' => 2,
            'required' => true,
        ]);
    }

}
```

```smarty
{Form->field name='ratio'}
```

## Options

Decimal adds no options. It takes all of [Number's](number.md#options):
`decimals`, `decimalPoint`, `thousandsSeparator`, `mask`, `spinner`,
`removeTrailingZeros`, `step`. `min` and `max` are written to the HTML
attributes but **are not validated** (see below). Common options:
[common options](../elements.md#common-options).

## Validation

| Check | Message (msgid) |
|---|---|
| required and empty | `This field is required!` |
| an array posted | `Invalid value.` |
| not a decimal number after the parse | `Must be a decimal number.` |

`Validation::decimal($value, true)` decides what counts as a decimal: a
`float`, or text with a `.` followed by digits.

- With `decimals` greater than `0`, every number is read as a `float`, so
  `12` is accepted as `12.0`.
- With `decimals` at `0` (the default), a whole number such as `12` is read
  as an `int` and **refused**, while `3,25` is accepted. Always give
  `decimals`.
- `min` and `max` are ignored: `'max' => 10` accepts `12`. Number's "whole
  number" rule is not applied either.

The browser gets the same attributes as `number` (`min`, `max`, `step`,
`required`).

## Value

Same as [Number](number.md#value). The parse removes the thousands separator
and reads the decimal separator. There is no format of its own, so in a
comma locale add a `format` callback. An empty value stays `null`.

## Rendering

Same as [Number](number.md#rendering): an `input` with `type="text"`, or
`type="number"` with `mask => false`. Real output, theme `nata`, with
`decimals` 2 and the value `1234.5`:

```html
<input id="f-price" name="f[price]" type="text" value="1234.5" class="…" step="any"
       aria-describedby="f-price-error" data-spinner="false" data-mask="true" data-decimals="2"
       data-decimal-point="." data-thousands-separator="," data-remove-trailing-zeros="false">
```

## Client side

None of its own. It writes the same `data-*` attributes as `number`, and no
core script reads them.

## Tips

- If you need limits, use `'element' => 'number', 'decimals' => 2, 'min' =>
  …, 'max' => …`, or add a `validation` callback to the decimal.
- If whole numbers must be accepted and the model must get a `float`, set
  `decimals`. `'valueType' => 'float'` (a common option) casts only what the
  model gets. The validation runs earlier, so `12` is still refused when
  `decimals` is `0`.
