# Phone (`'element' => 'phone'`)

Class `Nata\Form\Element\Phone`, extends [`Input`](input.md). A phone number
in an `<input type="tel">`, which gives phones the dial pad. It can have a
country-code `<select>` in front (`prefix`). The browser posts the number as
typed. The model gets it as a string without spaces (`"912345678"`,
`"+351912345678"`). The prefix, when there is one, is a separate field of
the form and goes to its own column.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Contact extends Form {

    public function initialize() {
        $this->add([
            'name' => 'phone',
            'element' => 'phone',
            'label' => __('Phone'),
            'required' => true,
            'attrs' => ['autocomplete' => 'tel'],
        ]);

        // Mobile with a country code select, saved in "mobile_prefix"
        $this->add([
            'name' => 'mobile',
            'element' => 'phone',
            'label' => __('Mobile'),
            'match' => '/^9[1236]\d{7}$/',
            'prefix' => [
                'options' => ['+351' => '351', '+34' => '34', '+33' => '33'],
                'value' => '351',
            ],
        ]);
    }

}
```

```smarty
{Form->field name='phone'}
{Form->field name='mobile'}
```

## Options

The options every element has are in
[common options](../elements.md#common-options), and the input options
(`prepend`, `append`, `placeholder`…) are on the [Input](input.md) page.

| Option | Type | Default | Effect |
|---|---|---|---|
| `prefix` | array | `null` | Adds a country-code select in front of the input. It is a separate [`select`](select.md) element of the form, loaded with `render => false` and drawn by the phone's widget. Keys below. |
| `match` (common) | string (regex) | `null` | Replaces the default check (digits only) with this regular expression. See Validation. |

Keys of `prefix`:

| Key | Default | Effect |
|---|---|---|
| `options` | `[]` | The country codes, in the app's option format (`[label => value]` by default). |
| `name` | `'<name>_prefix'` | Name of the prefix field, and of its model column. |
| `value` | none | The default code. **Give it**: without it PHP warns `Undefined array key "value"` (`Phone.php:86`). |
| other select options | | `label`, `attrs` (e.g. `['aria-label' => __('Country')]`)… |

Some prefix keys are fixed by the element, and the same key in `prefix` is
ignored: `required` (that of the phone), `empty` (empty when the phone is
empty), `enableChosen` (`true`: class `form-select-chosen`, for which the
core ships no script), `render` (`false`) and `type`.

## Validation

| Check | Message (msgid) |
|---|---|
| required and empty | `This field is required!` |
| an array posted | `Invalid value.` |
| without `match`: not numeric once spaces are removed | `Must be a valid phone number.` |
| with `match`: does not match the expression | `Must be a valid phone number.` |

So, without `match`, `912 345 678` and `+351 912 345 678` are valid. `912-345-678`,
`(21) 123 4567` and `912.345.678` are not: only spaces are removed. A plus
sign works only because PHP reads `+351…` as a number.

`match` is a regular expression, **not a country code**. `'match' => 'pt'`
is not supported. The country patterns of `Validation::phone()` cannot be
picked by name from the element. Write the expression. When it is anchored
`^…$`, it also becomes the `pattern` attribute (`pattern="9[1236]\d{7}"`).

The prefix is validated as a select: a code that is not one of its options is
refused with `Choose one of the options.` The prefix is not rendered as a
field of its own, so **that error is not shown**. The form is invalid with
no visible message. When the phone is empty, the prefix is empty too and is
not required.

## Value

**Parse:** every space is removed (`"912 345 678"` becomes `"912345678"`).
The value stays a string, so leading zeros and `+` are kept. **Format:** none.
An empty value is `null`.

The prefix is posted as `<form>[<name>_prefix]` and saved under that name.

## Rendering

The widget is `phone`: `type="tel"`, with the theme class key `input.tel`,
which falls back to `input`. With a prefix or addons, the controls go in the
theme's `group`, and the select gets the theme's `select` and `grouped`
classes and `aria-label="Country code"`. Real output, theme `nata`:

```html
<div class="form-group f-tel …">
  <div class="nata-field-head …"><label for="f-tel" class="…">Phone</label></div>
  <input id="f-tel" name="f[tel]" type="tel" class="…" aria-describedby="f-tel-error">
  <div id="f-tel-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

With a prefix:

```html
<div class="…">
  <select id="f-mobile_prefix" name="f[mobile_prefix]" class="…" aria-label="Country code">
    <option value="351">+351</option><option value="34">+34</option>
  </select>
  <input id="f-mobile" name="f[mobile]" type="tel" class="…" aria-describedby="f-mobile-error">
</div>
```

## Client side

None. The class `form-control-phone-prefixes` on the prefix select and
`form-select-chosen` (from `enableChosen`) are hooks for the app's own
scripts. The core has no script for them.

## Tips

- **Prefix select loses its value.** The prefix's options are matched against
  the *phone number's* value, not the prefix's own (`Phone.php:73`). So the
  saved or submitted code is never shown as selected: the select always
  starts on its first option. Until this is fixed, put the most common code
  first, or use two plain fields: a [`select`](select.md) for the code and a
  `phone` for the number, side by side in your template.
- **Portuguese numbers:** `'match' => '/^(?:\+?351)?[29]\d{8}$/'` (landlines
  and mobiles, optional country code). The server checks it after the spaces
  are removed. The browser checks the `pattern` attribute against the text as
  typed, so `912 345 678` looks `:user-invalid` while the server accepts it.
  Either allow spaces in the expression (`/^(?:\+?351)?[29](?: ?\d){8}$/`)
  or turn the attribute off with `'attrs' => ['pattern' => false]`.
- **Accept hyphens or dots:** remove them with a `parse` callback, which runs
  after the element's own:
  `'parse' => fn($value) => is_string($value) ? str_replace(['-', '.', '(', ')'], '', $value) : $value`.
- Add `'attrs' => ['autocomplete' => 'tel']` (or `tel-national`) so
  browsers can fill it in.
