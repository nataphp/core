# Name (`'element' => 'name'`)

Class `Nata\Form\Element\Name`, extends [`Text`](text.md). A person's name:
a text input whose value may contain only letters (of any alphabet),
spaces and hyphens. It posts one string and the model gets it as typed.

## Example

```php
public function initialize() {
    $this->add([
        'name' => 'full_name',
        'element' => 'name',
        'label' => __('Full name'),
        'required' => true,
        'maxLength' => 100,
        'attrs' => ['autocomplete' => 'name', 'autocapitalize' => 'words'],
    ]);
}
```

```smarty
{Form->field name='full_name'}
```

## Options

The options of [Text](text.md#options) (and so of [Input](input.md#options));
Name adds none. It is rendered as a `text` input (its widget type is `text`).

## Validation

- `Nata\Utility\Validation::humanName()`: `^[\p{L}\040\-]+$`, letters of any
  alphabet (accents included), the space and `-`. Error: **"Invalid
  characters. Only letters, whitespace and hyphens (-) are allowed."**
- Refused: apostrophes (`O'Brien`, `D'Ávila`), dots (`J. Silva`, `Jr.`),
  digits, commas.
- The rule is not sent to the browser (`\p{L}` is PHP syntax), so only the
  server checks it. `required` and the length rules give their attributes as
  on [Text](text.md#validation).

## Value

As typed, not trimmed nor capitalised. No parse or format of its own; for
example `'parse' => fn ($v) => preg_replace('/\s+/u', ' ', trim($v))` to
collapse spaces.

## Rendering

Widget `input`, `type="text"`, theme class `input`:

```html
<div class="form-group f-full_name w-full mb-5">
  <div class="nata-field-head mb-1.5"><label for="f-full_name" class="…">Full name<span class="…" aria-hidden="true">*</span></label></div>
  <input id="f-full_name" name="f[full_name]" type="text" class="…" autocomplete="name" autocapitalize="words" required maxlength="100" aria-describedby="f-full_name-counter f-full_name-error">
  <span id="f-full_name-counter" class="…" data-nata-counter-for="f-full_name" data-max="100" data-limit-class="text-red-500">0/100</span>
  <div id="f-full_name-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

## Client side

No script of its own (the counter, as on [Input](input.md#client-side)).

## Tips

- **Names with apostrophes or dots** are common (Irish, French, Italian,
  Portuguese names, initials). If your users may have them, use
  [text](text.md) with a rule of your own, e.g.
  `'match' => "/^[\p{L}\p{M}' .-]+$/u"` (checked on the server only).
- **First and last name**: two `name` elements with `autocomplete`
  `given-name` and `family-name`.
- Do not use `translate` on a name: the rule checks one string.
