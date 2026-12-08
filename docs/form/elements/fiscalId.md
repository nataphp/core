# FiscalId (`'element' => 'fiscalId'`)

Class `Nata\Form\Element\FiscalId`, extends [`Number`](number.md). A tax
identification number, such as the Portuguese NIF, checked with the
country's check digit. It is an identifier, not a quantity. The control is
`<input type="text" inputmode="numeric">`: phones show the numeric keyboard,
there is no spinner, and leading zeros stay in the field. The browser posts
the text. The element reads it as a number, so the model gets an **`int`**
(`123456789`), unless you set `valueType`.

`'element' => 'fiscal_id'` loads the same class (the name is camelized).

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Customer extends Form {

    public function initialize() {
        $this->add([
            'name' => 'nif',
            'element' => 'fiscalId',
            'label' => __('Tax number (NIF)'),
            'required' => true,
            'valueType' => 'string',
            'liveValidate' => true,
        ]);
    }

}
```

```smarty
{Form->field name='nif'}
```

## Options

The options every element has are in
[common options](../elements.md#common-options). Number's options are
inherited, but they make little sense here: `min`, `max` and `step` are
removed from the HTML.

| Option | Type | Default | Effect |
|---|---|---|---|
| `country` | string | `null` (uses `defaultCountry`) | Country whose rules are checked. Written as `data-country`. Getter/setter `$element->country('br')` (the setter lower-cases it). |
| `defaultCountry` | string | `'pt'` | The country when `country` is not given. It also selects the shorter error message. |
| `mask` | bool | `false` (Number: `true`) | Changed from Number's default. The type is always `text` anyway. |

## Validation

| Check | Message (msgid) |
|---|---|
| required and empty | `This field is required!` |
| an array posted | `Invalid value.` |
| invalid, country is the default one | `Must be a valid fiscal ID.` |
| invalid, another country | `Must be a valid fiscal ID for country "%s".` |

`Validation::fiscalId()` removes spaces and has rules for two countries only:

- `pt`: 9 digits, a valid first digit or pair (1, 2, 3, 5, 6, 8, or 45, 70,
  71, 72, 74, 75, 77, 79, 90, 91, 98, 99), and the mod-11 check digit.
- `br`: currently never valid. It requires 9 characters, then an 11-digit or
  `000.000.000-00` format (`Validation.php:1535`).

**Any other country throws `InvalidArgumentException`** ("Missing fiscal ID
validation for country …") during `isValid()`: a 500 error, not a form error.
Only use `pt` (or a country you have added to `Validation`).

The browser gets `required` and `inputmode="numeric"`. No `pattern` is
written unless you give an anchored `match`.

## Value

**Parse:** Number's. The locale's thousands separator is removed. If what is
left is numeric, it becomes an `int`. Spaces are removed only when they are
the locale's thousands separator. Otherwise `123 456 789` passes the check
(which ignores spaces) and reaches the model **with its spaces**.

**Format:** none. An empty value is `null`.

`'valueType' => 'string'` gives the model `'123456789'`, which is right for a
`VARCHAR` column. A leading zero is already lost in the parse, though. That
cannot happen with a valid Portuguese NIF.

## Rendering

The widget is `input`, `type="text"`, theme class key `input.text`. Number's
`data-*` attributes stay, except `data-spinner`. Real output, theme `nata`,
after validation:

```html
<input id="f-nif" name="f[nif]" type="text" value="123456789" class="…" inputmode="numeric"
       aria-describedby="f-nif-error" data-mask="false" data-decimals="0" data-decimal-point="."
       data-thousands-separator="," data-remove-trailing-zeros="false" data-country="pt">
```

`data-country` is written only when `country` is given, or after the
validation has read it.

## Client side

None of its own. With `liveValidate` the field is checked by the server on
`change`/`blur`, so the user sees "Must be a valid fiscal ID." without
submitting the form. See
[live validation](../../../src/Form/README.md#live-validation-of-a-field).

## Tips

- **Remove spaces in every locale:** add
  `'parse' => fn($value) => is_string($value) ? (int)str_replace(' ', '', $value) : $value`,
  or keep a string with `valueType` and a parse that only removes spaces.
- **Give `country` in lower case** (`'pt'`). From the configuration it is
  not lower-cased: `'PT'` works for the check, but it is written as
  `data-country="PT"` and gets the "for country" message.
- Add `'attrs' => ['autocomplete' => 'off']` if browsers fill it in with
  something else.
