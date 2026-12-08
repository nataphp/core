# Number (`'element' => 'number'`)

Class `Nata\Form\Element\Number`, extends [`Input`](input.md). A number
typed in the user's own format: `1 234,5` in Portuguese, `1,234.5` in
English. The browser posts the text as typed. The element reads it with the
locale's separators and the model gets an `int`, or a `float` when the
element has `decimals` or the value has a fractional part. It is also the
base of [`decimal`](decimal.md) and [`fiscalId`](fiscalId.md).

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Product extends Form {

    public function initialize() {
        $this->add([
            'name' => 'quantity',
            'element' => 'number',
            'label' => __('Quantity'),
            'required' => true,
            'min' => 1,
            'max' => 99,
        ]);

        $this->add([
            'name' => 'weight',
            'element' => 'number',
            'label' => __('Weight'),
            'decimals' => 3,
            'min' => 0,
            'append' => 'kg',
        ]);
    }

}
```

```smarty
{Form->open form='Product'}
    {Form->field name='quantity'}
    {Form->field name='weight'}
    {Form->buttons}
{Form->close}
```

`$this->add()` takes one array with `name`. Calling it with a name and a
second array, `$this->add('quantity', [...])`, adds a **group** called
`quantity` instead.

## Options

These are the options of this type only. The options every element has are in
[common options](../elements.md#common-options), and the ones every input has
(`prepend`, `append`, `placeholder`…) are on the [Input](input.md) page.

| Option | Type | Default | Effect |
|---|---|---|---|
| `min` | int\|float | `null` | Lowest value accepted (`0` counts as a limit). Written as the `min` attribute too. |
| `max` | int\|float | `null` | Highest value accepted (`0` counts as a limit). Written as the `max` attribute too. |
| `step` | int\|float\|string | `'any'` | The `step` attribute only. The server does not check it. |
| `decimals` | int | `0` | Decimal places. With `0` a fractional value is an error. With more, the value is read as a `float`. Also used to format the `min`/`max` numbers in the error messages. |
| `decimalPoint` | string | the locale's (`Number::format()['decimals']`) | The decimal separator the user types. |
| `thousandsSeparator` | string | the locale's (`Number::format()['thousands']`) | The thousands separator the user types. It is removed before reading the number. |
| `removeTrailingZeros` | bool | `false` | Written to `data-remove-trailing-zeros` for a script. The server ignores it. |
| `mask` | bool | `true` | `true`: `type="text"` (the user can type separators). `false`: `type="number"`, the browser's own number field. See the Tips. |
| `spinner` | bool | `false` | `true` forces `type="text"` and writes `data-spinner="true"` for a script. The core has no script for it. |

The locale's separators are the app's `Nata\Utility\Number::format()`
defaults, usually set in `config/bootstrap.inc.php`:

```php
\Nata\Utility\Number::format(['thousands' => '.', 'decimals' => ',']);   // Portuguese style
```

Each element reads them when it is built. `decimalPoint` and
`thousandsSeparator` override them for one field.

Each option has a getter/setter of the same name (`$element->min()`,
`$element->decimals(2)`…).

## Validation

The value is parsed first (see Value). Then the checks run in this order:

| Check | Message (msgid) |
|---|---|
| required and empty (`0` is not empty) | `This field is required!` |
| an array posted (`name[]=…`), even with `multiple` | `Invalid value.` |
| not numeric after the parse | `Must be numeric.` |
| a fraction while `decimals` is `0` (`3.7` is not cut to `3`) | `Must be a whole number.` |
| under `min` | `Must be equal or greater than %s.` (the limit formatted with `decimals` and the separators, e.g. `0,50`) |
| over `max` | `Must be equal or lower than %s.` |

After these come the common length and `match` rules. They check the
**characters** of the parsed number, not its size: `'between' => [1, 10]`
means 1 to 10 characters. To limit the value, use `min` and `max`.

The browser gets `min`, `max` and `step`, and `required` when the field is
required. On the default `type="text"` the browser ignores `min`, `max` and
`step`, so only the server checks them. `minlength`, `maxlength` and `pattern`
come from the length and `match` rules, as on any text input. A number never
shows the character counter.

## Value

**Parse (UI to model).** This runs only on text, never on a number that is
already a number:

1. Remove every `thousandsSeparator`.
2. Replace `decimalPoint` with `.`.
3. If the result is numeric, it becomes an `int` when it is a whole number and
   `decimals` is `0`, or a `float` otherwise. Anything else is left as is, and
   the validation refuses it.

With `decimalPoint => ','` and `thousandsSeparator => '.'`:

| Posted | `decimals` | Model gets |
|---|---|---|
| `'1.234'` | 0 | `1234` |
| `'1.234,56'` | 2 | `1234.56` |
| `'3,5'` | 0 | error `Must be a whole number.` |
| `'12'` | 2 | `12.0` |
| `''` | any | `null` (not parsed, not validated unless required) |

A `parse` callback runs after this, on the number.

**Format (model to UI).** Number has no format of its own. The model's value
is printed as PHP prints it (`1234.56`, with a dot and no grouping). A valid
submitted value is shown the same way. An invalid value is shown as the user
typed it, next to its error. To show the locale's format, add a `format`
callback. In a locale where the decimal separator is a comma you must add one
(see Tips).

## Rendering

The widget is `input`, with the theme class key `input.text`, or
`input.number` with `mask => false`. Addons (`prepend`, `append`…) put the
input in the theme's `group`. Real output, theme `nata`, `min` 1, `max` 99,
value 3:

```html
<div class="form-group f-qty …">
  <div class="nata-field-head …"><label for="f-qty" class="…">Quantity</label></div>
  <input id="f-qty" name="f[qty]" type="text" value="3" class="…" min="1" max="99" step="any"
         aria-describedby="f-qty-error" data-spinner="false" data-mask="true" data-decimals="0"
         data-decimal-point="." data-thousands-separator="," data-remove-trailing-zeros="false">
  <div id="f-qty-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

With `'decimals' => 2, 'append' => '€'` in the `daisyui` theme, the control
is:

```html
<div class="join w-full"><input id="f-price" name="f[price]" type="text" class="input input-bordered w-full join-item"
  step="any" … data-decimals="2" …><span class="btn join-item no-animation bg-base-200 border-base-300">€</span></div>
```

## Client side

The `data-*` attributes (`data-mask`, `data-spinner`, `data-decimals`,
`data-decimal-point`, `data-thousands-separator`,
`data-remove-trailing-zeros`) describe the field for a script. **No script
of the core reads them.** `nata.form.js` does not format the number while it
is typed, and it does not draw a spinner. The core's input mask
(`components/mask.js`) works only on inputs with the class `form-input-mask`
and a pattern, not on numbers. If your app needs live formatting, write a
small script that reads these attributes. `nata.number.format(num, decimals,
decPoint, thousandsSep, removeTrailingZeros)` from `nata.js` does the
formatting.

## Tips

- **Comma locales need a `format`.** The model's `12.5` is shown as `12.5`. In
  a locale with `thousands => '.'`, the next submit reads it as `125`. Show
  it in the locale's format so it parses back to the same number:

  ```php
  'decimals' => 2,
  'format' => fn($value) => number_format($value, 2, ',', '.'),
  ```

- **`mask => false` in comma locales.** `type="number"` posts `12.5` whatever
  the locale. With `thousandsSeparator => '.'` that becomes `125`. Use
  `mask => false` only when the separators are `.` for decimals and
  something other than `.` for thousands. Or set them on the element:
  `'decimalPoint' => '.', 'thousandsSeparator' => ''`.
- **Price in euros, stored as cents:**

  ```php
  $this->add([
      'name' => 'price',
      'element' => 'number',
      'label' => __('Price'),
      'decimals' => 2,
      'min' => 0,
      'append' => '€',
      'parse' => fn($euros) => is_float($euros) || is_int($euros) ? (int)round($euros * 100) : $euros,
      'format' => fn($cents) => number_format($cents / 100, 2, ',', '.'),
  ]);
  ```

  `parse` gets the number that has already been read (`12,5` becomes `12.5`)
  and returns `1250`. The validation then checks the cents, so `min` is in
  cents too (`'min' => 100` for 1 €). Text that is not a number is passed
  through as is, for the validation to refuse.
- **A number that is not a quantity** (a code, a document number, a postal
  code) should not be `number`. Use `text` with `match`, or
  [`fiscalId`](fiscalId.md) / [`postal`](postal.md). Leading zeros would be
  lost, and a thousands separator would be stripped.
- Use `step` for the keyboard arrows of a `type="number"` field. To enforce
  multiples on the server, use a `validation` callback.
