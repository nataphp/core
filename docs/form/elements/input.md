# Input (`'element' => 'input'`)

Class `Nata\Form\Element\Input`, extends `Nata\Form\Element` (see
[common options](../elements.md#common-options)). It is the base of every
single-line text field: [text](text.md), [email](email.md), [url](url.md),
[search](search.md), [password](password.md), [color](color.md),
[hidden](hidden.md) and, through `text`, [name](name.md); the number, date,
phone and other typed fields build on it too. It adds input addons (text or
buttons before and after the control), a `placeholder`, `multiple`, the
`readonly` attribute and the automatic sentence of the length rules. You can
use it directly: it posts one string, the model gets that string, and the
control is `<input type="text">` unless you give another `type` in `attrs`.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Contacts extends Form {

    public function initialize() {
        // The base element, with an HTML type the core has no element for
        $this->add([
            'name' => 'extension',
            'element' => 'input',
            'label' => __('Extension'),
            'attrs' => ['type' => 'tel', 'inputmode' => 'numeric', 'autocomplete' => 'off'],
            'maxLength' => 6,
        ]);
    }

}
```

```smarty
{Form->field name='extension'}
```

The options below are written for `input` but are mostly used on its
children (`'element' => 'text'`, `'email'`…).

## Options

| Option | Type | Default | Effect |
|---|---|---|---|
| `prepend` | string\|array | `null` | Addon(s) before the control, each in a `<span>` with the theme's `addon` class. **Raw HTML**, not escaped. An array gives several addons. |
| `append` | string\|array | `null` | Addon(s) after the control, as `prepend`. |
| `prependButton` | string\|array | `null` | `<button type="button">` addon(s) before the control (theme class `addon.button`); the string is the button's inner HTML, not escaped. No behaviour is attached: wire it with your own script. |
| `appendButton` | string\|array | `null` | The same, after the control. |
| `placeholder` | string | `null` | The `placeholder` attribute, unless `attrs` already has one. The render option `placeholder` wins over both. |
| `multiple` | bool | `false` | Adds the `multiple` attribute and lets the element accept an array as its value (otherwise an array posted to the field is refused with "Invalid value."). Useful on [hidden](hidden.md); see the tip below for the others. |
| `clearUrl` | string | `null` | Stored (`clearUrl()`), but nothing renders it in 3.0: no clear link is shown. |
| `regex` | | `null` | Accepted and ignored. Use the common option `match` for a pattern. |

What Input changes from `Element`:

- `readOnly => true` puts the `readonly` attribute on the control (and, as for
  every element, the posted value is ignored).
- `maxLength` (or `length`) becomes `maxlength`; see [Validation](#validation).
- The value shown is cut to `maxLength` (or `length`) characters, see
  [Value](#value).

## Validation

Input has no rule of its own. The common rules (`required`, `length`,
`minLength`, `maxLength`, `between`, `match`, `validation`) apply, and the
renderer turns them into constraint attributes when the HTML type is text-like
(`text`, `email`, `password`, `search`, `tel`, `url`):

| Rule | Attribute |
|---|---|
| `required` | `required` (not on a disabled or read-only field) |
| `minLength`, `between[0]`, `length` | `minlength` |
| `maxLength`, `between[1]`, `length` | `maxlength` |
| `match` (a `/^…$/` or `/^…$/u` regex the browser understands) | `pattern` |

`<form>` always has `novalidate`: these attributes inform CSS
(`:user-invalid`), the keyboard and the counter; the server validates.

Hints of the length rules, written by Input when the element has no
`description`:

| Rules | Hint |
|---|---|
| `length` | "Length of %d characters" (description) |
| `minLength` and `maxLength`, or `between` | "Minimum of %d and maximum of %d characters" |
| `minLength` only | "Minimum length of %d characters" |
| `maxLength` only | a counter `0/80` under the control (or, when the theme turns the counter off, "Maximum length of %d characters") |

A theme can drop these hints with `'lengthHint' => false` and the counter with
`'counter' => false` (see [src/Form/README.md](../../../src/Form/README.md#attributes)).

An array posted to a field that is neither `multiple` nor `translate` fails
with "Invalid value.".

## Value

- Parse and format: none of its own; the common `parse`/`format` callbacks
  apply. The value is not trimmed: `"  ana "` reaches the model as typed.
- Empty: an empty string is empty; when the field is not required it is
  valid and the model keeps its value, or gets the element's `value` (the
  default) when it has none (see [elements.md](../elements.md#common-options)).
- Shown value: `getValueOutput()` cuts the value to `maxLength` (or `length`)
  characters, in characters, not bytes. A model value longer than the limit
  is therefore shown cut, and saved cut on the next submit.

## Rendering

Widget `input`. The HTML `type` comes from `attrs['type']` when given, else
from the element type (`email`, `url`, `search`, `password`, `color`…, see
each page), else `text`. Theme class key `input.<type>` falling back to
`input`.

Without addons (theme `nata`):

```html
<div class="form-group f-extension …">
  <div class="nata-field-head mb-1.5"><label for="f-extension" class="…">Extension</label></div>
  <input id="f-extension" name="f[extension]" type="tel" class="…" inputmode="numeric" autocomplete="off" maxlength="6" aria-describedby="f-extension-counter f-extension-error">
  <span id="f-extension-counter" class="…" data-nata-counter-for="f-extension" data-max="6" data-limit-class="text-red-500">0/6</span>
  <div id="f-extension-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

With addons (`'prepend' => '€', 'append' => '.00'`) the control is wrapped in
the theme's `group` and gets the `grouped` class:

```html
<div class="flex w-full …">
  <span class="shrink-0 inline-flex …">€</span>
  <input id="f-price" name="f[price]" type="text" class="… flex-1 min-w-0" aria-describedby="f-price-error">
  <span class="shrink-0 inline-flex …">.00</span>
</div>
```

`prependButton`/`appendButton` give `<button type="button" class="…">…</button>`
in the same group. In `daisyui` the group is `join w-full` and each part a
`join-item`.

A translatable element (`translate`, see [text](text.md#value)) renders one
`<input>` per language.

## Client side

- `data-nata-counter-for` (the counter): `counter.js` updates `37/100` as the
  user types and adds the theme's `counter.limit` class at the maximum.
- Addon buttons have no script of their own.

## Tips

- **Another HTML type**: put it in `attrs` (`'attrs' => ['type' => 'tel']`).
  Do not use the `type` config key: it is the 2.x name of `element` and would
  load another element class.
- **Addons are HTML**: never put user data in `prepend`/`append` without
  escaping it (`h()`); an icon is fine: `'prepend' => '<svg …></svg>'`.
- **`multiple` on a text-like field** adds the attribute and accepts an array,
  but the control is still one `<input name="f[x]">` (no `[]`) and an array
  value is shown JSON-encoded. Only [hidden](hidden.md) renders one input
  per value. For a list typed by the user, use a `parse` callback that splits a
  string, or an [autocomplete](autocomplete.md).
- **Do not set `maxLength` smaller than the column holds** on an edit form: the
  value is shown cut and saved cut.
