# Password (`'element' => 'password'`)

Class `Nata\Form\Element\Password`, extends [`Input`](input.md). A password:
`<input type="password">` with a show/hide button. It posts one string and the
model gets it **as typed, not hashed**: hash it in the entity or the table. The
value is never written back into the page or into the form's JSON.

## Example

```php
public function initialize() {
    $this->add([
        'name' => 'password',
        'element' => 'password',
        'label' => __('Password'),
        'required' => true,
        'minLength' => 8,
        'number' => true,
        'uppercase' => true,
        'attrs' => ['autocomplete' => 'new-password'],
    ]);
}
```

```smarty
{Form->field name='password'}
```

## Options

Every option of [Input](input.md#options), plus:

| Option | Type | Default | Effect |
|---|---|---|---|
| `show` | bool | `true` | The show/hide button. **`'show' => false` in the config is ignored** in 3.0 (only a truthy value is read); turn it off with `$this->elements()->get('password')->show(false)` or in `beforeRender`. |
| `number` | bool | `null` | Must contain a digit `0-9`. |
| `uppercase` | bool | `null` | Must contain an uppercase letter (`\p{Lu}`, any alphabet). |
| `lowercase` | bool | `null` | Must contain a lowercase letter (`\p{Ll}`). |
| `specialChars` | bool | `null` | Must contain a character that is not a letter, digit or `_` (`[^\w]`). |

Password never accepts an array (`multiple` and `translate` do nothing).

## Validation

The common rules first (`required`, `minLength`, `maxLength`…), then the kinds
of characters, all missing ones in one message:

- **"Must contain at least %s"** (context `password_requirements`), `%s` being
  the list of "a number", "uppercase letter", "lowercase letter", "one special
  character" joined with "and": *"Must contain at least a number, uppercase
  letter and one special character"*.

The description is written for you when the element has none, from
`minLength` and the character rules ("minimum of %d characters", "must contain
at least %s", context `password_requirements`):

```html
<p id="f-password-description" class="…">Minimum of 8 characters and must contain at least a number and uppercase letter.</p>
```

Constraint attributes: `required`, `minlength`, `maxlength`, `pattern`. The
character rules are not sent to the browser.

## Value

- Posted → model: as typed (no trim, no hash).
- Model → field: never. The widget drops the `value` attribute, so a form
  shown again after an error, or an edit form, has an empty password.
- `toArray()` (the form's JSON for AJAX) has `value` null.
- An **empty** password on an edit form is valid when not required and is
  saved as `''` over the stored value. See [Tips](#tips).

## Rendering

Widget `password`. The input gets the theme's `input` class, `grouped`, and
`input-show-password`; the group gets `password.group` and
`nata-form-input-group`; the button `password.toggle` and
`btn-nata-form-toggle-show-password`:

```html
<div class="form-group f-password w-full mb-5">
  <div class="nata-field-head mb-1.5"><label for="f-password" class="…">Password<span class="…" aria-hidden="true">*</span></label></div>
  <div class="flex w-full … relative nata-form-input-group">
    <input id="f-password" name="f[password]" type="password" class="… input-show-password flex-1 min-w-0" autocomplete="new-password" required minlength="8" aria-describedby="f-password-description f-password-error">
    <button type="button" class="absolute right-3 top-1/2 … btn-nata-form-toggle-show-password" aria-label="Show password" aria-controls="f-password" aria-pressed="false" data-label-show="Show password" data-label-hide="Hide password">
      <span class="nata-form-show-password-icon"><svg …></svg></span>
      <span class="nata-form-hide-password-icon" hidden><svg …></svg></span>
    </button>
  </div>
  <p id="f-password-description" class="…">Minimum of 8 characters and must contain at least a number and uppercase letter.</p>
  <div id="f-password-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

The icons are inline SVG sized by their own attributes: no icon font or CSS
of the app is needed. In `daisyui` the button is `btn btn-ghost btn-sm absolute
right-2 …`.

With `'attrs' => ['autocomplete' => 'off']` a hidden decoy password input
comes first, so browsers that ignore `autocomplete="off"` fill the decoy
instead:

```html
<input type="password" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
<input id="f-pw" name="f[pw]" type="password" class="…" autocomplete="off" …>
```

## Client side

`password.js` listens to clicks on `.btn-nata-form-toggle-show-password`
(one listener on the document, so rows added later work): it switches the
input named by `aria-controls` between `password` and `text`, sets
`aria-pressed`, swaps `aria-label` with `data-label-show`/`data-label-hide`
and the two icons (`hidden`).

## Tips

- **Edit forms**: leave the password out of the entity when it is empty,
  e.g. name the element `new_password` (not a column) and, in the controller
  or the entity, hash it into `password` only when it is not empty. Do not
  bind the element to the hashed column.
- **Confirmation field**: a second password element and a `validation`
  callback:

  ```php
  $this->add([
      'name' => 'password_confirm',
      'element' => 'password',
      'label' => __('Repeat the password'),
      'validation' => function ($element) {
          if ($element->data()->request() !== $this->elements()->get('password')->data()->request()) {
              $element->error(__('The passwords do not match.'));
              return false;
          }
          return true;
      },
  ]);
  ```

- **`autocomplete`**: `new-password` on sign-up and change forms (password
  managers then offer a strong one), `current-password` on login.
- Your own description replaces the automatic one; `'description' => false`
  removes it.
