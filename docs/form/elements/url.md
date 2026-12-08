# Url (`'element' => 'url'`)

Class `Nata\Form\Element\Url`, extends [`Input`](input.md). A web address:
`<input type="url">` (the URL keyboard on phones). It posts one string; a
value typed without a scheme (`example.com`) gets `http://` before the
validation, so the model always gets a full URL (`http://example.com`).

## Example

```php
public function initialize() {
    $this->add([
        'name' => 'website',
        'element' => 'url',
        'label' => __('Website'),
        'placeholder' => 'https://',
        'maxLength' => 255,
    ]);
}
```

```smarty
{Form->field name='website'}
```

## Options

The options of [Input](input.md#options); Url adds none. `multiple` makes
the parse and the validation apply to each value of an array. Url does not
take `translate`.

## Validation

- `Nata\Utility\Validation::url($value, true)`: a scheme is required (the
  parse adds `http://`), one of `http`, `https`, `ftp`, `ftps`, `sftp`,
  `file`, `news`, `gopher`, then an IPv4, `[IPv6]` or hostname, an optional
  port, path, query and fragment. Error: **"It must be a valid URL."**
- Constraint attributes: `type="url"`, plus `required`, `minlength`,
  `maxlength`, `pattern` from the common rules. The browser does not block a
  value without a scheme (`novalidate`), so `example.com` reaches the server
  and is accepted.

## Value

| Typed | Model gets |
|---|---|
| `example.com` | `http://example.com` |
| `https://example.com/a?b=1` | as typed |
| `ftp://files.example.com` | as typed |
| `` (empty) | nothing changes (an empty value is not parsed) |

No format: the stored URL is shown as is. An invalid value is shown again as
the user typed it, not with the added `http://`. Use `parse` (it runs after
the type's) to normalise further, e.g. force `https`:

```php
'parse' => fn ($v) => is_string($v) ? preg_replace('~^http://~i', 'https://', $v) : $v,
```

## Rendering

Widget `input`, `type="url"`, theme class `input`.

```html
<div class="form-group f-website w-full mb-5">
  <div class="nata-field-head mb-1.5"><label for="f-website" class="…">Website</label></div>
  <input id="f-website" name="f[website]" type="url" class="…" placeholder="https://" maxlength="255" aria-describedby="f-website-counter f-website-error">
  <span id="f-website-counter" class="…" data-nata-counter-for="f-website" data-max="255" data-limit-class="text-red-500">0/255</span>
  <div id="f-website-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

## Client side

No script of its own.

## Tips

- **A fixed prefix**: `'prepend' => 'https://'` shows it as an addon; the user
  types `example.com` and the parse still adds `http://`. Add a `parse` that
  adds `https://` instead if that is what you want stored.
- **Only some hosts** (a social profile): add `'match' => '~^https?://(www\.)?instagram\.com/~'`.
  A rule that is not `/^…$/` is checked only on the server (no `pattern`).
- A `mailto:` or `tel:` link is not a URL for this element; use [email](email.md)
  or a phone field.
