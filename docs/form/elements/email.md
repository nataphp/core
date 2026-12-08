# Email (`'element' => 'email'`)

Class `Nata\Form\Element\Email`, extends [`Input`](input.md). An email
address: `<input type="email">`, so phones show the email keyboard. It posts
one string; the server checks it is a valid address and the model gets the
string. With `host` the user types only the account (`ana`), the field shows
`@example.com` after it, and the model gets `ana@example.com`.

## Example

```php
public function initialize() {
    $this->add([
        'name' => 'email',
        'element' => 'email',
        'label' => __('Email'),
        'required' => true,
        'attrs' => ['autocomplete' => 'email'],
        'description' => __('We never share it.'),
    ]);

    // Staff accounts of one domain: type "ana", save "ana@example.com"
    $this->add([
        'name' => 'work_email',
        'element' => 'email',
        'label' => __('Work email'),
        'host' => 'example.com',
    ]);
}
```

```smarty
{Form->field name='email'}
{Form->field name='work_email'}
```

## Options

Every option of [Input](input.md#options), plus:

| Option | Type | Default | Effect |
|---|---|---|---|
| `host` | string | `null` | The email domain. A value without `@` is completed with `@<host>` when posted; a model value is shown as its account (the part before `@`). Unless you set `append`, the field gets the addon `@<host>`. |

Email does not take `translate`. `multiple` is accepted but does not work
end to end, see [Tips](#tips).

## Validation

- Each value must pass `Nata\Utility\Validation::email()` (letters of any
  alphabet, digits and `!#$%&'*+/=?^_\`{|}~-` in the local part, a valid
  hostname). Error: **"This email is invalid."**
- No DNS check. For "already registered", use a `validation` callback, or
  `$form->invalidate()` in the controller after `isValid()`
  ([errors from the controller](../form.md#errors-from-the-controller)), and
  `'liveValidate' => true` to check it as the user leaves the field.
- Constraint attributes: `type="email"`, plus `required`, `minlength`,
  `maxlength`, `pattern` from the common rules.

## Value

| Direction | Without `host` | With `'host' => 'example.com'` |
|---|---|---|
| Posted → model (parse) | as typed | `ana` → `ana@example.com`; `ana@other.org` is kept as typed |
| Model → field (format) | as stored | `ana@example.com` → `ana` |

The `parse`/`format` callbacks run after these. The value is not trimmed and
not lowercased: add `'parse' => fn ($v) => strtolower(trim($v))` if you
compare emails. An invalid value is shown again as typed, next to its error.

## Rendering

Widget `input`, `type="email"`, theme class `input` (`input.email` if the
theme defines it).

```html
<div class="form-group f-email w-full mb-5">
  <div class="nata-field-head mb-1.5"><label for="f-email" class="…">Email<span class="text-red-500 ml-0.5" aria-hidden="true">*</span></label></div>
  <input id="f-email" name="f[email]" type="email" class="…" autocomplete="email" required aria-describedby="f-email-description f-email-error">
  <p id="f-email-description" class="…">We never share it.</p>
  <div id="f-email-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

With `host`, the account in an addon group:

```html
<div class="flex w-full …">
  <input id="f-work_email" name="f[work_email]" type="email" value="ana" class="… flex-1 min-w-0" aria-describedby="f-work_email-error">
  <span class="shrink-0 inline-flex …">@example.com</span>
</div>
```

## Client side

No script of its own; the common validation display and live validation
apply.

## Tips

- **`host` and `type="email"`**: the browser's own check is off (`novalidate`),
  so typing only `ana` is fine. If a theme or script calls
  `checkValidity()`, give the field `'attrs' => ['type' => 'text', 'inputmode' => 'email']`.
- **Several addresses**: `'multiple' => true` puts `multiple` on the input,
  which posts one comma-separated string (`a@b.pt, c@d.pt`); the server does
  not split it and refuses it as one invalid email. Split it yourself:
  `'parse' => fn ($v) => is_string($v) ? array_map('trim', explode(',', $v)) : $v`
  together with `'multiple' => true`, and `format` back to a string with
  `fn ($v) => is_array($v) ? implode(', ', $v) : $v`.
- **`host` is for one domain only**: the format shows any stored address as its
  account, whatever its domain. A stored `ana@other.org` is shown as `ana` and,
  if the form is saved again, becomes `ana@example.com`. Do not use `host` on
  a field that can hold addresses of other domains.
- **Login forms**: `'attrs' => ['autocomplete' => 'username']` next to a
  [password](password.md) with `autocomplete="current-password"`.
