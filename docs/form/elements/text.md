# Text (`'element' => 'text'`)

Class `Nata\Form\Element\Text`, extends [`Input`](input.md). The everyday
single-line text field: `<input type="text">`. It posts one string and the
model gets that string, unchanged (not trimmed). Its only addition to Input
is translation: with `translate` it renders one input per language, posts
`name[<lang>]` and the model gets an array keyed by language code.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Posts extends Form {

    public function initialize() {
        $this->add([
            'name' => 'title',
            'element' => 'text',
            'label' => __('Title'),
            'required' => true,
            'maxLength' => 80,
            'placeholder' => __('A short, clear title'),
        ]);

        $this->add([
            'name' => 'code',
            'element' => 'text',
            'label' => __('Code'),
            'length' => 6,
            'match' => '/^[A-Z0-9]+$/',
            'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
        ]);
    }

}
```

```smarty
{Form->field name='title'}
{Form->field name='code' class='uppercase tracking-widest'}
```

## Options

Every option of [Input](input.md#options) (`prepend`, `append`,
`prependButton`, `appendButton`, `placeholder`, `multiple`), plus:

| Option | Type | Default | Effect |
|---|---|---|---|
| `translate` | bool | the model's (see below) | One input per language; the value is an array `['pt' => …, 'en' => …]`. When not given, the form turns it on for a field the model's Translate behaviour lists. The languages are the common option `languages`, by default `I18n::available()`. |

## Validation

No rule of its own: `required`, the length rules, `match` and `validation`
from the [common options](../elements.md#common-options), with the
constraint attributes and hints described in [Input](input.md#validation):

```html
<input id="f-code" name="f[code]" type="text" class="…" autocomplete="off" spellcheck="false" minlength="6" maxlength="6" pattern="[A-Z0-9]+" aria-describedby="f-code-description f-code-error">
<p id="f-code-description" class="…">Length of 6 characters</p>
```

Error messages of the common rules: "This field is required!", "%s has %d
characters. Must have at most %d characters." (and "at least" for the
minimum), "Invalid value." for an array posted to a field without `translate`
or `multiple`.

With `translate`, the length and match rules apply to each language's value
and an empty language is not checked; `required` is met when at least one
language has a value.

## Value

- Parse/format: none of its own; use `parse`/`format` for conversions
  (`'parse' => fn ($v) => trim($v)` to trim).
- Model value with `translate`: `['pt' => 'Olá', 'en' => 'Hello']`; each
  input is named `f[title][pt]`, `f[title][en]`.
- `(string)$element` returns the value, or the current locale's one when
  translated.
- The shown value is cut to `maxLength` (see [Input](input.md#value)).

## Rendering

Widget `input`, `type="text"`, theme class `input`.

```html
<div class="form-group f-title w-full mb-5">
  <div class="nata-field-head mb-1.5">
    <label for="f-title" class="…">Title<span class="text-red-500 ml-0.5" aria-hidden="true">*</span></label>
  </div>
  <input id="f-title" name="f[title]" type="text" class="…" placeholder="A short, clear title" required maxlength="80" aria-describedby="f-title-counter f-title-error">
  <span id="f-title-counter" class="…" data-nata-counter-for="f-title" data-max="80" data-limit-class="text-red-500">0/80</span>
  <div id="f-title-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

In `daisyui` the control is `class="input input-bordered w-full"` (plus
`input-error` when invalid).

Translated (`'translate' => true`), one container per language; the
placeholder is the language's name unless you give one; no counter (the
"Maximum length" sentence is shown instead):

```html
<div class="form-lang-container" data-lang-code="pt">
  <input id="f-title-pt" name="f[title][pt]" type="text" value="Olá" class="… form-control-translate" placeholder="Português" lang="pt" maxlength="80" aria-describedby="…" data-lang-code="pt">
</div>
<div class="form-lang-container" data-lang-code="en">
  <input id="f-title-en" name="f[title][en]" type="text" value="Hello" class="… form-control-translate" placeholder="English" lang="en" maxlength="80" aria-describedby="…" data-lang-code="en">
</div>
```

## Client side

- The counter (`data-nata-counter-for`), see [Input](input.md#client-side).
- `translate.js` builds the language tabs over the `.form-lang-container`
  boxes and shows one language at a time.

## Tips

- **Label as placeholder** for compact forms: `{Form->field name='title' label='placeholder'}`.
- **Uppercase codes**: `'parse' => fn ($v) => strtoupper(trim($v))` keeps the
  model clean; the `match` rule then checks the parsed value.
- **Translated with a maximum**: in 3.0 `translate` together with `maxLength`
  (or `length`) shows the inputs empty and raises "Array to string conversion"
  warnings (`Input::getValueOutput()` cuts the array as a string). Until it is
  fixed, check the length in a `validation` callback instead of `maxLength`
  on translated fields.
- A person's name: [name](name.md); an email: [email](email.md); several lines:
  [textarea](textarea.md).
