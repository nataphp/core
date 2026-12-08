# Postal (`'element' => 'postal'`)

Class `Nata\Form\Element\Postal`, extends [`Input`](input.md). A postal
code, checked against the format of a country (Portugal by default:
`1234-567`). It is an `<input type="text">`, not a number: a postal code can
have a hyphen, a space or letters, and leading zeros. The model gets the
string as typed.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Address extends Form {

    public function initialize() {
        $this->add([
            'name' => 'postal_code',
            'element' => 'postal',
            'label' => __('Postal code'),
            'required' => true,
            'placeholder' => '1234-567',
            'attrs' => ['autocomplete' => 'postal-code'],
        ]);
    }

}
```

```smarty
{Form->field name='postal_code'}
```

## Options

The options every element has are in
[common options](../elements.md#common-options), and the input options
(`placeholder`, `prepend`…) are on the [Input](input.md) page.

| Option | Type | Default | Effect |
|---|---|---|---|
| `country` | string | `'pt'` | ISO code of the country whose format is checked. Getter/setter `$element->country('es')` (the setter lower-cases it). |
| `match` (common) | string (regex) | `null` | Replaces the country's format with this regular expression. |

## Validation

| Check | Message (msgid) |
|---|---|
| required and empty | `This field is required!` |
| an array posted | `Invalid value.` |
| does not match the country's format, and the country has an example | `Must be a valid postal code for country "%s". Example: %s.` (`PT`, `1234-567`) |
| does not match, no example for the country | `Must be a valid postal code for country "%s".` |
| does not match, `country` empty | `Must be a valid postal code.` |

`Validation::postal()` has a format for these countries only: `pt`, `br`,
`us`, `uk`, `ca`, `it`, `de`, `be`, `mz`. Any other country (`es`, `fr`…) has
no format, so **every value is accepted** unless you give `match`. The
examples in the messages come from `Validation::$postalPlaceholders` (about
30 countries).

The formats of `pt` (`\d{4}-\d{3}`), `br` and `mz` are not anchored. A value
that *contains* a valid code passes, e.g. `x1000-001y` for `pt`. To be
strict, give an anchored `match`:

```php
'match' => '/^\d{4}-\d{3}$/',
```

An anchored `match` also becomes the `pattern` attribute. The browser
otherwise gets only `required` and the length attributes, as any text input.

## Value

No parse and no format: the model gets the text as posted, as a string. An
empty value is `null`.

## Rendering

The widget is `input`, `type="text"`, theme class key `input.text`. Real
output, theme `nata`:

```html
<div class="form-group f-zip …">
  <div class="nata-field-head …"><label for="f-zip" class="…">Postal code</label></div>
  <input id="f-zip" name="f[zip]" type="text" class="…" aria-describedby="f-zip-error">
  <div id="f-zip-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

## Client side

None by default. To force the format while typing, the core's input mask
works on any input with the class `form-input-mask`. It passes every `data-*`
attribute to the InputMask library, loaded from
`{baseUrl}/nata/input-mask.min.js`, a file the app must provide:

```php
'attrs' => ['class' => 'form-input-mask', 'data-mask' => '9999-999'],
```

## Tips

- **Country chosen in the same form:** set it before validating, in the
  controller or in the form's `beforeValidation`:
  `$form->elements()->get('postal_code')->country($country)`.
- **Show the expected format:** `Validation::postalPlaceholder('pt')` returns
  `1234-567`. Use it as `placeholder`.
- **Other countries:** always give `match` for a country with no format, or the
  field accepts anything.
- Add `'attrs' => ['autocomplete' => 'postal-code']` so browsers can fill it
  in.
