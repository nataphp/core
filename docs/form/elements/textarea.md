# Textarea (`'element' => 'textarea'`)

Class `Nata\Form\Element\Textarea`, extends `Nata\Form\Element` (see
[common options](../elements.md#common-options)); it is **not** an
[Input](input.md), though it has the same addons. Text of several lines:
`<textarea>`. It posts one string (line breaks included) and the model gets
it as typed; with `translate` it posts `name[<lang>]` and the model gets an
array keyed by language code.

## Example

```php
public function initialize() {
    $this->add([
        'name' => 'bio',
        'element' => 'textarea',
        'label' => __('About you'),
        'rows' => 5,
        'maxLength' => 500,
        'allowUrls' => false,
        'attrs' => ['placeholder' => __('A few words about you')],
    ]);
}
```

```smarty
{Form->field name='bio'}
{Form->field name='bio' attrs=['rows' => 8]}   {* render option wins over 'rows' *}
```

## Options

| Option | Type | Default | Effect |
|---|---|---|---|
| `rows` | int | `3` | The `rows` attribute (unless `attrs` or the render gives one). |
| `allowUrls` | bool | `true` | `false` refuses text that looks like it has a link (see Validation). |
| `translate` | bool | the model's | One textarea per language, as on [Text](text.md#options). |
| `editor` | bool | `false` | Adds the class `form-text-editor`, which the editor script turns into a rich text editor. Prefer the [editor](editor.md) element, see Tips. |
| `prepend`, `append`, `prependButton`, `appendButton` | string\|array | `null` | Addons around the textarea, as on [Input](input.md#options) (raw HTML). |
| `text` | | `null` | Accepted and ignored; the text is the `value` (`text()` is an alias of `value()`). |

Not available on a textarea, unlike Input: `placeholder` (use
`'attrs' => ['placeholder' => …]` or the render option `placeholder`),
`multiple`, and the `readonly` attribute (see Tips).

## Validation

- `allowUrls => false`: `Nata\Utility\Validation::containsUrl()` refuses a
  value that is a URL, or contains `http`, `www`, `<a`, `/a>` or `href`
  (after removing spaces and reading "dot"/"slash" written out). Error:
  **"URLs are not allowed."** It is a spam heuristic: case-sensitive (`WWW`
  passes) and it misses `example.com` inside a sentence.
- Common rules: `required`, `minLength`, `maxLength`, `length`, `between`,
  `match`; the constraint attributes `required`, `minlength`, `maxlength`,
  `pattern` are put on the textarea. A maximum alone gives the character
  counter, as on [Input](input.md#validation). Line breaks: the browser's
  `maxlength` and the counter count one character each, but the browser posts
  them as `\r\n` and the server's length rules count two. A text with line
  breaks that fits the counter can fail "Must have at most %d characters" (see
  Tips). Unlike Input, the textarea writes no
  automatic minimum/exact length sentence.
- An array posted to it fails with "Invalid value." unless `translate`.

## Value

- As typed, line breaks included; not trimmed. No parse or format of its own.
- The value is escaped as the textarea's content (`Tom &amp; Jerry`); the
  value shown is never cut to `maxLength`.
- With `translate`: `['pt' => …, 'en' => …]`; `required` is met when one
  language has text.

## Rendering

Widget `textarea` (theme class `textarea`; in `daisyui` `textarea
textarea-bordered w-full`, `textarea-error` when invalid).

```html
<div class="form-group f-bio w-full mb-5">
  <div class="nata-field-head mb-1.5"><label for="f-bio" class="…">About you</label></div>
  <textarea id="f-bio" name="f[bio]" class="…" placeholder="A few words about you" rows="5" maxlength="500" aria-describedby="f-bio-counter f-bio-error"></textarea>
  <span id="f-bio-counter" class="…" data-nata-counter-for="f-bio" data-max="500" data-limit-class="text-red-500">0/500</span>
  <div id="f-bio-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

Translated, one `.form-lang-container` per language, each textarea with
`lang`, `data-lang-code`, the class `form-control-translate` and the
language name as placeholder:

```html
<div class="form-lang-container" data-lang-code="pt"><textarea id="f-body-pt" name="f[body][pt]" class="… form-control-translate" rows="3" placeholder="Português" lang="pt" …>…</textarea></div>
<div class="form-lang-container" data-lang-code="en"><textarea id="f-body-en" name="f[body][en]" class="… form-control-translate" rows="3" placeholder="English" lang="en" …>…</textarea></div>
```

With addons the textarea is wrapped in the theme's `group`, as on
[Input](input.md#rendering). `widget='editor'` renders the same textarea.

## Client side

- The counter (`data-nata-counter-for`, `counter.js`).
- `translate.js`: language tabs over the `.form-lang-container` boxes.
- `editor.js` replaces every `textarea.form-text-editor` with a Quill editor
  (also in group rows added later).

## Tips

- **Rich text**: use `'element' => 'editor'` ([editor](editor.md)) rather
  than `'editor' => true`: the editor element labels the field correctly
  (a `<label for>` would point at the hidden textarea) and has the editor's
  own options.
- **Read-only text**: `'readOnly' => true` ignores the posted value, but in
  3.0 the textarea does not get the `readonly` attribute; add it yourself:
  `'readOnly' => true, 'attrs' => ['readonly' => true]`, or show the text with
  [staticText](staticText.md).
- **`allowHtml`** (on the label and description) is ignored on a textarea in
  3.0: `Textarea::initialize()` does not store the configuration the renderer
  reads it from.
- **Line breaks and `maxLength`**: normalise them before the validation, so
  the server counts like the counter:
  `'parse' => fn ($v) => is_string($v) ? str_replace("\r\n", "\n", $v) : $v`.
- **Auto-growing textarea**: CSS only, `{Form->field name='bio' class='field-sizing-content'}`
  (browsers that support `field-sizing`), or `rows` large enough.
