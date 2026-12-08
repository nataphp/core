# Building forms

A form is a PHP class that says **what** is asked and how it is validated.
The controller loads it with the Form component, gives it the entity to fill,
asks `isValid()` and saves. The template prints it with the
[template helper](helper.md). The theme decides how it looks, not the form class
([themes](../../src/Form/README.md#2-themes)).

This page covers the form class, fieldsets, groups of rows, conditional and
translated fields, hidden fields, CSRF, the controller side and the form-level
options. It ends with a [worked example](#worked-example). For what one
field can do, see [Elements](elements.md) and the
[element reference](elements.md#element-types).

All HTML on this page was rendered by the current code with the `nata`
theme. Long class lists are shortened to `class="…"`.

## The form class

### Where it lives and how it is named

A form is a class in `App\Form` that extends `Nata\Form\Form`. Its file is in `src/Form/`:

| Alias given to `Form->get()` | Class | File | Form name |
|---|---|---|---|
| `'Contact'` | `App\Form\Contact` | `src/Form/Contact.php` | `contact` |
| `'ContactMessage'` | `App\Form\ContactMessage` | `src/Form/ContactMessage.php` | `contact_message` |
| `'User/Main'` | `App\Form\User\Main` | `src/Form/User/Main.php` | `user__main` |
| `'Blog.Post'` | `<Blog plugin namespace>\Form\Post` | the plugin's `src/Form/Post.php` | `post` |

The registry looks for the class in the app (or the plugin), then in
`Nata\Form\`. The **form name** is the short class name, underscored. You can
also pass it yourself with `['form' => 'signup']`. The form name is used for:

- the HTML names of the fields: `contact[email]`;
- the key the submitted data is read from: `$request->data('contact')`;
- the `<form>`: `name="contact"`, `id="form-contact"`, `class="nata form-contact"`;
- the ids of the fields: `contact-email`.

A base class for the app (`App\Form\App extends Nata\Form\Form`) is a good
place for helpers that several forms share.

### Hooks

| Method | When |
|---|---|
| `initialize()` | In the constructor, after the configuration is applied. Add the elements here and set form options. |
| `startup()` | Right after `initialize()`. |
| `beforeValidation($event)` | At the start of `isValid()`. |
| `afterValidation($event, $valid)` | At the end of `isValid()`. `$valid` is the result so far. See [rules across fields](#rules-across-fields-aftervalidation). |
| `beforeRender($event)`, `afterRender($event)` | Only around `$form->render()`, which is what `{Form->render form=…}` calls. `{Form->open}` … `{Form->close}` does not fire them. |

Elements listen to the same `Form.beforeValidation` and
`Form.afterValidation` events. The form is registered first, so its hooks
run before those of its elements. For example, the [upload](elements/upload.md)
element moves its files in its own `afterValidation`.

`theme()`, `layout()`, `columnSize()` and `labelAsPlaceholder()` were
removed in 3.0 and throw a `FormException` that names the replacement
([what changed](../../src/Form/README.md#1-what-changes-from-2x)).

### Adding elements

```php
namespace App\Form;

use Nata\Form\Form;

class Signup extends Form {

    public function initialize() {
        $this->addElement('email', [
            'element' => 'email',
            'label' => __('Email'),
            'required' => true,
        ]);

        $this->add(['name' => 'nickname', 'element' => 'text', 'label' => __('Nickname')]);

        $this->elements()->loadAll([
            ['name' => 'birthday', 'element' => 'date', 'label' => __('Birthday')],
        ]);

        $this->addButton(['name' => 'save', 'type' => 'submit', 'text' => __('Create account')]);
    }

}
```

| Method | Adds |
|---|---|
| `add(array $config)` | an element, or a button when the array has `button` or a `type` of `submit`/`button`/`link`. Returns the element or button. |
| `add('name', array $elements, array $config = [])` | a **group of rows** named `name`. A non-empty second argument always means a group. |
| `addElement($name, array $config)` / `elements()->load(...)` | an element (returns nothing / the element) |
| `elements()->loadAll([...])` | several elements |
| `addFieldset($name, array $config)` | a [fieldset](#fieldsets) |
| `addGroup($name, array $config)` | a [group of rows](#groups-of-rows) |
| `addButton(array $config)` | a button: `type` (`submit`, `button`, `link`), `text`, `name`, `url`, `attrs`, `disabled`, `block`. A `button` key alone (no `type`) is a plain `<button type="button">`. |

> `$this->add('email', ['element' => 'email', …])` does not add an
> element. It makes a group named `email`. Use `addElement()` or
> `add(['name' => 'email', …])`.

Each element's options (label, rules, attributes, value, `parse`/`format`)
are in [Elements](elements.md). This page covers only what the form does
with them.

Collections: `elements()`, `fieldsets()`, `groups()` and `buttons()` have
`get($name)` (or `get()` for all), `has($name)`, `loaded()`, `count()` and
`unload($name)`. Use these to change a form from a controller, for example
`$form->elements()->get('role')->disabled(true)` or
`$form->elements()->unload('role')`.

### Rows

Elements with the same `row` are rendered side by side through the
theme's `row.tpl`, a 2 to 6 column grid in the core themes. Use names for
rows, not numbers ([why](elements.md#rows)):

```php
$this->addElement('name', ['element' => 'text', 'label' => __('Name'), 'row' => 'sender']);
$this->addElement('email', ['element' => 'email', 'label' => __('Email'), 'row' => 'sender']);
```

```html
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
  <div><div class="form-group contact-name …">…</div></div>
  <div><div class="form-group contact-email …">…</div></div>
</div>
```

The order on the page is the order of `add`. `{Form->fields}` and
`$form->render()` print the form's own elements first, then its groups,
then its fieldsets. To mix them, print each part with `{Form->field}`,
`{Form->group}` and `{Form->fieldset}` ([helper](helper.md)).

### Hidden fields

```php
$this->addElement('source', ['element' => 'hidden', 'value' => 'newsletter']);
$this->addElement('plan_id', ['element' => 'hidden', 'value' => $planId, 'readOnly' => true]);
```

A hidden field is never part of a row. If no `{Form->field}` or
`{Form->fields}` printed it, `{Form->close}` prints it.

A plain hidden field takes the value the browser sends, and anyone can change that value.
Add `'readOnly' => true` (or `disabled`) when the value must come from the server.
Such an element ignores the request: its `value` is used only when the data
(entity) has none, and it is not validated.

### Conditional fields

`showWhen` / `hideWhen` show or hide a field's `.form-group` in the browser
from the value of another field:

```php
$this->addElement('subject_other', [
    'element' => 'text',
    'label' => __('Which subject?'),
    'showWhen' => ['subject' => 'other'],
    'required' => fn ($element) => $element->form()->elements()->get('subject')->value() === 'other',
]);
```

```html
<input id="contact-subject_other" name="contact[subject_other]" type="text" class="…"
       aria-describedby="contact-subject_other-error"
       data-show-when="{&quot;subject&quot;:{&quot;field&quot;:&quot;subject&quot;,&quot;id&quot;:&quot;contact-subject&quot;,&quot;value&quot;:&quot;other&quot;}}">
```

This only changes what is displayed. The server validates a hidden field like any other.
A field that is required only when it is shown needs a `required` Closure,
as above. Details and limits (lists of radios or checkboxes, `this.<field>`
in a group row) are in [conditional display](elements.md#conditional-display).

### Translated fields

A text-like element with `'translate' => true` gets one control per
language, inside a `form-lang-container`:

```php
$this->addElement('title', [
    'element' => 'text',
    'label' => __('Title'),
    'translate' => true,
    'languages' => ['pt' => 'Português', 'en' => 'English'],   // default: I18n::available()
    'required' => true,
]);
```

```html
<div class="form-lang-container" data-lang-code="pt">
  <input id="f-title-pt" name="f[title][pt]" type="text" class="…" placeholder="pt" lang="pt" required aria-describedby="f-title-error" data-lang-code="pt">
</div>
<div class="form-lang-container" data-lang-code="en">
  <input id="f-title-en" name="f[title][en]" type="text" class="…" placeholder="en" lang="en" required aria-describedby="f-title-error" data-lang-code="en">
</div>
<div id="f-title-error" class="nata-field-error">…</div>
```

- `languages` is keyed by locale code. The values can be anything: an
  `L10n` gives its `language` as the placeholder; otherwise the placeholder is the code.
- The value is an array `locale => text`. `required` means that **at least
  one** language is filled in.
- When the form's data is an entity whose table has the `Translate`
  behaviour for that field, `translate` is on without being set. The form
  reads the existing translations, and on save it writes them back to the entity.
- The form option `translate` is stored but nothing reads it. Set
  `translate` on each element.

## Fieldsets

```php
$this->addFieldset('who', [
    'title' => __('Who'),
    'description' => __('About you'),
    'elements' => [
        ['name' => 'name', 'element' => 'text', 'label' => __('Name'), 'required' => true],
    ],
]);
$this->addFieldset('what', [
    'title' => __('What'),
    'elements' => [
        ['name' => 'note', 'element' => 'textarea', 'label' => __('Note')],
    ],
    'groups' => [/* group configurations, as addGroup() */],
]);
```

```html
<fieldset id="fsform-fieldset-who" class="…" title="Who">
  <legend class="…">About you</legend>
  <div class="form-group fsform-name …">…<input id="fsform-name" name="fsform[name]" …>…</div>
</fieldset>
```

| Option | Default | Effect |
|---|---|---|
| `title` | | the `title` attribute of `<fieldset>` |
| `description` | | the `<legend>` in the core themes. Without it there is no legend. |
| `elements`, `groups` | `[]` | their configurations |
| `template` | `fieldset` | another template of the theme (`templates/Form/<theme>/<template>.tpl`) |
| `layout` | | the default layout of its fields |

A fieldset groups fields only on the page. Its fields are named and stored
like the form's own fields (`fsform[name]`, `$form->data('name')`). In the JSON,
they are under `fieldsets.<id>.elements`.

`$form->invalidate()` does not reach a fieldset's element. Use
`$form->fieldsets()->get('who')->elements()->get('name')->error(…)`.
The helper's `{Form->field name='name'}` does find it.

## Groups of rows

A group is a list of rows with the same fields (order items, phone numbers,
a `hasMany` association). The user adds and removes rows in the browser
([groups.js](javascript.md)).

```php
$this->addGroup('items', [
    'legend' => __('Items'),
    'title' => '{product|append:" × "}{qty}',
    'defaultTitle' => __('New item'),
    'addRowText' => __('Add item'),
    'max' => 5,
    'elements' => [
        ['name' => 'product', 'element' => 'text', 'label' => __('Product'), 'required' => true, 'row' => 'line'],
        ['name' => 'qty', 'element' => 'number', 'label' => __('Qty'), 'required' => true, 'row' => 'line'],
    ],
]);
```

```html
<section>
  <header class="…">Items</header>
  <div id="orderform-items" data-group="items" data-max="5" class="…">
    <div id="orderform-items-0" class="… group-row">
      <div class="…" data-group-toggle data-title-pattern="{product|append:&quot; × &quot;}{qty}" data-default-title="New item">
        <span class="panel-toggle-title …">New item</span>
        <div class="…"><a class="… remove" href="#" title="Remove this row?" …>…</a>…</div>
      </div>
      <div class="p-4" data-group-content>
        <div class="grid … md:grid-cols-2">
          <div>…<input id="orderform-items-0-product" name="orderform[items][0][product]" …>…</div>
          <div>…<input id="orderform-items-0-qty" name="orderform[items][0][qty]" …>…</div>
        </div>
      </div>
    </div>
    <button class="… panel-group-add-another" type="button">… Add item</button>
  </div>
</section>
```

| Option | Default | Effect |
|---|---|---|
| `elements` | | the fields of a row. An entry with a `group` key is a nested group. |
| `legend` | | the heading above the rows |
| `title` | | the row header: a text, a pattern with `{field}` tokens, or a Closure `fn (GroupRow $row) => …` |
| `defaultTitle` | `__('New')` | the header when the title is empty |
| `addRowText` | `__('Add another')` | the add button's text |
| `max` | none | the most rows: `data-max`. The browser hides the add button at the limit. **The server does not check it.** |
| `required` | `false` | `false`: a row left completely empty is skipped (its fields' `required` is switched off) and dropped from the data. `true`: every row is validated. |
| `template` | `group` | another template of the theme |
| `layout` | | the default layout of its fields |

How the rows work:

- With no data, the group shows one empty row. With data (the entity's
  property named like the group, or the submitted rows), it shows one row
  per entry, keyed as given.
- Field names are `<form>[<group>][<index>][<field>]`. Ids are
  `<form>-<group>-<index>-<field>`. The helper finds one field with
  `{Form->field name='items.0.qty'}`.
- A row whose data has an `id` gets a hidden `id` field, so the ORM updates
  that row instead of creating a new one.
- After a valid submit, the group's data is the list of non-empty rows with
  **their indexes kept** (`[0 => […], 5 => […]]`). Rows that were in the data
  but not in the request (removed in the browser) are unset.
- The `{field}` title pattern is applied by the browser. The server renders
  `defaultTitle` at first. Pattern syntax (`append`, `prepend`, `separator`,
  `scope`, `{_count|offset:1}`) is in
  [groups.dynamic-title.md](../../frontend/src/js/form/groups.dynamic-title.md).
- A string `title` that is also the name of a PHP function (`'Date'`,
  `'Count'`, `'Key'`…) is **called** as a function and fails. Use a Closure or a pattern.

In the JSON, a group is under `groups.<id>.rows.<index>.elements`.

## CSRF and the timestamp

**CSRF.** `$this->Form->get()` adds a read-only hidden `_csrfToken` (HTML
name `_csrfToken`, not prefixed) to every form with method POST, AJAX or not.
The token comes from the `CsrfProtection` middleware. Without the middleware,
the component checks the request itself. A POST with a missing or wrong token
throws `InvalidCsrfTokenException` before the action uses the form. To leave
the token out, call `$this->Form->get('Search', ['csrfToken' => false])`. The token is printed by
`{Form->fields}` or `{Form->close}` ([per opening](../../src/Form/README.md#per-opening)).

**Timestamp.** Use it to detect that the record changed after the form was opened:

```php
$form = $this->Form->get('Post', ['data' => $post, 'timestamp' => $post->modified]);

if ($form->outdated()) {
    $this->Alert->warning(__('This post was changed by someone else. Reload it before saving.'));
    return;
}
```

`timestamp` takes a `Time`, a date string or a Unix integer, and adds a
hidden `___timestamp`. `outdated()` is true when the form was submitted
without that field or with an older value. `isValid()` does not check this:
call `outdated()` yourself. After a valid AJAX submit, the response carries
the new `timestamp` and `nata.form.js` updates the field.

Both hidden fields end up in the data of a valid form like any other field:
`$entity->_csrfToken` and `$entity->___timestamp` are set. They are not
columns, so they are not stored, but they appear in `$entity->toArray()`.

## The controller side

### Loading the form

The Form component loads itself when you use `$this->Form`. It also loads the `Form` and
`Alert` helpers.

```php
$form = $this->Form->get('Contact', ['data' => $message]);
```

`get($alias, $options)` passes `$options` to the form's constructor (the
[form options](#form-options)) plus `csrfToken`. The instance is kept in
`Nata\Form\FormRegistry` for the rest of the request, so
`{Form->open form='Contact'}` in the template prints the **same** form, with
its data and errors.

- Call `$this->Form->get()` once per form per request. A second call with
  options throws `RuntimeException: You cannot configure "Contact"…`. The
  component always adds `csrfToken`, so even an identical second call
  throws. Keep the instance, or use `FormRegistry::get('Contact')` without
  options.
- `$this->Form->exists('Contact')` tells whether the class exists.
- Without the component (a command, a test), call
  `new \App\Form\Contact(['form' => 'contact', 'data' => …])` or
  `FormRegistry::get('Contact', [...])`. Neither adds the CSRF field.

### Passing data in

`data` is what the form shows and fills: an entity (the usual case) or an
array.

- On display, each field shows the entity's property with the same name,
  or its `value` option when the entity has none.
- On `isValid()`, each **valid** field's value is set on the entity.
  Read-only and disabled fields keep the entity's value, or take their
  `value` when the entity is empty. Request keys that are not elements are
  ignored. This protects against mass assignment.
- Valid fields are set on the entity **even when another field is invalid**.
  Save only when `isValid()` is true.
- An entity with an `id` adds the class `edit` to the `<form>`.
- `'duplicate' => true` removes the `id` from the data and marks the entity
  as new, so saving creates a copy. Give it in the options of `get()`.

### Validating and reading values

```php
if (!$form->isValid()) {
    return;                       // first display, or errors: the view shows them
}
```

`isValid()` is false when nothing was submitted for this form (no
`contact[…]` in the request). It validates the form's own elements, its fieldsets and its
groups, runs `afterValidation`, and keeps the result: calling it again
returns the same answer. Its `$callback` parameter is never called. Put the
code that should run on success after the `if`.

| Method | Returns |
|---|---|
| `submitted()` | whether the request has data for this form |
| `validated()` | whether `isValid()` already ran |
| `isEmpty()` | true when nothing was submitted, or every editable field came empty |
| `data()` | the form's data as an array: entity values merged with the valid submitted values |
| `data('email')` | one value (dot paths work: `data('address.city')`) |
| `$form->elements()->get('email')->value()` | the field's value as shown in the UI (formatted) |
| `submittedData()` | the raw request data under the form's key |
| `hasEntity()` | whether `data` is an entity |

With an entity, you can also read the values from the entity itself:
`$message->email`.

### Errors from the controller

For an error found after validation (by the model, an API, a rule that needs
the database):

```php
if ($form->isValid() && $this->Users->exists(['email' => $user->email])) {
    $form->invalidate('email', __('This email is already registered.'));
}
```

`invalidate($field, $message)` puts the message on the field, makes
`isValid()` return false from then on, and the error reaches both the JSON and the
rendered page. It finds only the form's own elements. For a fieldset's or a
row's element, call `->error($message)` on the element.

### Rules across fields: `afterValidation()`

Inside the form class, `afterValidation()` sees the result. To reject the
form, set the error and change the event's `valid` value:

```php
public function afterValidation($event, $valid) {
    if ($valid && $this->data('ends') < $this->data('starts')) {
        $this->elements()->get('ends')->error(__('The end must be after the start.'));
        $event->data('valid', false);
    }
}
```

> Calling `$this->invalidate()` here is **not enough**. `isValid()` stores
> the event's `valid` value after the hook, so the controller still gets
> `true` and saves. Meanwhile the JSON says `isValid: false` and shows the
> error. Always set `$event->data('valid', false)` as well.

For a rule that one field needs (format, range, a callback), use the
element's own validation ([custom validation](elements.md#custom-validation)).
For a rule that changes what is required, use a `required` Closure
([conditional fields](#conditional-fields)).

### Saving and answering

```php
if (!$form->isValid()) {
    return;
}
if (!$this->Messages->save($message)) {
    $this->Alert->error(__('The message was not sent.'));
    return;
}
$this->Alert->success(__('Thank you, we will reply soon.'));
$this->redirect(['action' => 'index']);
```

What the browser gets depends on how the form was sent.

**AJAX** (the default: the `<form>` has `form-ajax`, and `nata.form.js` sends
it as JSON with `X-Requested-With: XMLHttpRequest`):

- If the action renders, the Form component switches the response to JSON
  and sets the view variable `form`. The JSON view encodes **every** view
  variable that is not null, plus the `alerts`. Do not `set()` an entity
  you would not want sent to the browser.

  ```json
  {
    "form": {
      "form": "contact",
      "timestamp": null,
      "clear": false,
      "disable": false,
      "isValid": false,
      "refererUrl": null,
      "fieldsets": [],
      "elements": {
        "contact-email": {
          "isValid": false, "isEmpty": false, "vartype": null,
          "error": "Please use a real address.",
          "value": "ana@example.com",
          "required": "This field is required!",
          "id": "contact-email"
        }
      },
      "groups": []
    }
  }
  ```

  `nata.form.js` shows each error under its field and scrolls to the first one.
  [JavaScript](javascript.md) covers the client side.
- `$this->redirect($url)` answers an AJAX request with status 201 and the
  header `Nata-Location: <url>`. The script then goes to that page.
- To stay on the page after success, set what the script should do before
  the response is rendered:

  ```php
  $form->clear(true);      // reset the form's fields
  $form->disable(true);    // disable its controls and submit buttons
  ```

  Set them **after** a successful save, not in `initialize()`. The script
  applies `clear` to every answer that has it, so an answer with errors
  would wipe what the user typed.

**Not AJAX** (`$this->ajax(false)` in the form class, a button with
`data-nata-no-ajax` or `formtarget`, or no JavaScript): the browser posts
the form natively. The action re-renders the page with the errors in the
fields, and `$this->redirect()` sends a normal `Location` (Post/Redirect/Get).
The Form component answers JSON only to an AJAX request
([responses](../../src/Form/README.md#responses)).

**Going back.** On a first display (not submitted), the form stores the
page the user came from in the session (`Form.<form>.refererUrl`) when that
page has a different path. Use it for "Cancel" (`{Form->refererUrl}` in the
template) and to go back after saving:

```php
$this->redirect($form->consumeRefererUrl() ?: ['action' => 'index']);
```

### Live validation

With `'liveValidate' => true`, the browser asks the server about a field
when it changes. The request runs the same action with
`_validate_field=<name>`, and `isValid()` validates only that field and
returns false. Put side effects that should not run then (an alert, a log)
behind `if (!$form->validateField())`. The details are in
[live validation](../../src/Form/README.md#live-validation-of-a-field).

### Several submit buttons

`formaction`, `formmethod`, `formtarget` and `data-nata-no-ajax` on a button
work as in a native form
([several submit buttons](../../src/Form/README.md#several-submit-buttons)).
The submitted button's `name`/`value` is sent too, so the action can tell
which button was pressed.

### File uploads

The [upload](elements/upload.md) element sends files to storage on its own,
before the form is submitted. The form posts only references to the files, and
the element moves them into place in its `afterValidation`, once the form is valid. A
form post that carries `$_FILES` is refused by default: `isValid()` returns
false **without any error message**. For a plain `<input type="file">` read
by the controller, call `$this->allowFiles(true)` (this adds
`enctype="multipart/form-data"`) and `$this->ajax(false)`, because an AJAX
form is sent as JSON and cannot carry files.

## Form options

Give them in the options of `$this->Form->get()` (or the constructor), or
call the method in `initialize()`.

| Option | Method | Default | Effect |
|---|---|---|---|
| `form` | `form()` | the underscored class name | form name: prefix of field names and ids, key of the request data, `name` of `<form>` |
| `id` | `id()` | the form name | `<form id="form-<id>">`, and **also** the prefix of the fields' ids and HTML names (see [things to know](#things-to-know)) |
| `data` | `data($entity)` | none | the entity or array to show and fill |
| `action` | `action()` | the current URL with its query | `action` of `<form>`. Takes any `Router::url()` argument. |
| `method` | `method()` | `'post'` | `'get'` reads the query string (search forms) and adds no CSRF token |
| `ajax` | `ajax()` | `true` | `form-ajax` class: sent by `nata.form.js`. `'ajax' => false` as an option is **ignored**: call `$this->ajax(false)`. |
| `allowFiles` | `allowFiles()` | `false` | accept a request with `$_FILES`, and add `enctype="multipart/form-data"` |
| `timestamp` | `timestamp()` | none | hidden `___timestamp`, for `outdated()` |
| `clear` | `clear()` | `false` | JSON `clear`: the script resets the form |
| `disable` | `disable()` | `false` | `<form disabled>` and JSON `disable`. Elements added **after** it are disabled: not validated and not written to the data. |
| `duplicate` | `duplicate()` | none | drop the data's `id` and mark the entity new. Only works as an option (it must be set before the elements are added). |
| `detectChanges` | (option only) | `false` | `data-detect-changes`: the script marks changed fields |
| `confirmPageLeave` | `confirmPageLeave()` | none | `data-confirm-page-leave`: warn before leaving with unsaved changes (needs `detectChanges`) |
| `liveValidate` | `liveValidate()` | `false` | `data-live-validate`: [live validation](#live-validation) |
| `flattenData` | `flattenData()` | `false` | read the request without the form-name key (`q` instead of `search[q]`). Field names keep the prefix. |
| `refererUrl` | `refererUrl()` | the referer of the first display | the URL kept for "back" |
| `submittedData` | `submittedData()` | read from the request | give the data yourself (tests, a command) |
| `attrs` | `attributes()` / `attrs()` | | extra attributes of `<form>` |
| `csrfToken` | (component only) | `true` | `false`: no `_csrfToken` field |
| `translate` | `translate()` | `false` | stored and returned, nothing else. Use `translate` on the elements. |

Getters and setters share the name: `$form->ajax()` reads the value and
`$form->ajax(false)` sets it (and returns the form). Other public methods:
`request()`, `dataManager()`, `toArray()` / `jsonSerialize()` (the JSON
above), `render()`, `className()`, `registryAlias()`. `allow()` and `deny()`
exist but have no effect.

**Set options that change the `<form>` tag in `initialize()`.** The tag's
attributes are built once. For an entity with an `id`, they are built at the
end of the constructor, so calling `$form->ajax(false)`, `action()`
or `disable()` on it later in the controller does not change the tag (`liveValidate()` and `allowFiles()` do update it).

## Worked example

A contact form: a select with a conditional "other" field, two fields in a
row, a cross-check in `afterValidation()`, an AJAX submit that clears the
form on success, and native submission as a fallback.

### The form class

```php
// src/Form/Contact.php
namespace App\Form;

use Nata\Form\Form;

class Contact extends Form {

    public function initialize() {
        $this->addElement('name', [
            'element' => 'text',
            'label' => __('Name'),
            'required' => true,
            'maxLength' => 100,
            'row' => 'sender',
            'attrs' => ['autocomplete' => 'name'],
        ]);
        $this->addElement('email', [
            'element' => 'email',
            'label' => __('Email'),
            'required' => true,
            'row' => 'sender',
            'attrs' => ['autocomplete' => 'email'],
        ]);
        $this->addElement('subject', [
            'element' => 'select',
            'label' => __('Subject'),
            'required' => true,
            'options' => [
                '@valueAsKey' => true,
                '' => __('Choose a subject'),
                'sales' => __('Sales'),
                'support' => __('Support'),
                'other' => __('Something else'),
            ],
        ]);
        $this->addElement('subject_other', [
            'element' => 'text',
            'label' => __('Which subject?'),
            'showWhen' => ['subject' => 'other'],
            'required' => fn ($element) => $element->form()->elements()->get('subject')->value() === 'other',
        ]);
        $this->addElement('message', [
            'element' => 'textarea',
            'label' => __('Message'),
            'required' => true,
            'between' => [10, 2000],
        ]);
        $this->addButton(['name' => 'send', 'type' => 'submit', 'text' => __('Send')]);
    }

    public function afterValidation($event, $valid) {
        if ($valid && str_ends_with((string)$this->data('email'), '@example.com')) {
            $this->elements()->get('email')->error(__('Please use a real address.'));
            $event->data('valid', false);
        }
    }

}
```

### The controller

```php
// src/Controller/Contact.php
namespace App\Controller;

class Contact extends App {

    public function index() {
        $this->loadModelIn('Messages');
        $message = $this->Messages->newEntity();

        $form = $this->Form->get('Contact', ['data' => $message]);

        if (!$form->isValid()) {
            return;   // first display, or the errors (JSON to AJAX, the page otherwise)
        }

        if (!$this->Messages->save($message)) {
            $this->Alert->error(__('Your message was not sent. Please try again.'));
            return;
        }

        $this->Alert->success(__('Thank you! We will reply soon.'));

        if ($this->request->is('ajax')) {
            $form->clear(true);                         // stay on the page, empty form
            return;
        }
        $this->redirect(['action' => 'index']);         // native POST: Post/Redirect/Get
    }

}
```

### The template

```smarty
{* templates/Contact/index.tpl *}
<h1>{__('Contact us')}</h1>

{Form->open form='Contact' class='space-y-4'}
    {Form->field name='subject'}
    {Form->fields}
    {Form->buttons}
{Form->close}
```

`{Form->field}` prints the subject first. `{Form->fields}` prints the rest
in order: the `sender` row, the conditional field, the message, and the CSRF
token. `{Form->buttons}` prints the submit button, tied to the form with `form="form-contact"`.

### What the browser gets

```html
<form id="form-contact" class="nata form-contact form-ajax space-y-4" data-detect-changes="false" action="/contact" method="post" name="contact" role="form" novalidate="novalidate" data-form="contact" data-nata-form-theme="nata">
  <div class="form-group contact-subject …">
    <div class="nata-field-head …">
      <label for="contact-subject" class="…">Subject<span class="…" aria-hidden="true">*</span></label>
    </div>
    <select id="contact-subject" name="contact[subject]" class="…" required aria-describedby="contact-subject-error">
      <option value="" selected>Choose a subject</option>
      <option value="sales">Sales</option>
      <option value="support">Support</option>
      <option value="other">Something else</option>
    </select>
    <div id="contact-subject-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
  </div>
  <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div><div class="form-group contact-name …">
      …<input id="contact-name" name="contact[name]" type="text" class="…" autocomplete="name" required maxlength="100" aria-describedby="contact-name-counter contact-name-error">
      <span id="contact-name-counter" class="…" data-nata-counter-for="contact-name" data-max="100" …>0/100</span>…
    </div></div>
    <div><div class="form-group contact-email …">
      …<input id="contact-email" name="contact[email]" type="email" class="…" autocomplete="email" required aria-describedby="contact-email-error">…
    </div></div>
  </div>
  <div class="…">
    …<input id="contact-subject_other" name="contact[subject_other]" type="text" class="…" aria-describedby="contact-subject_other-error" data-show-when="{…&quot;id&quot;:&quot;contact-subject&quot;,&quot;value&quot;:&quot;other&quot;}}">…
  </div>
  <div class="form-group contact-message …">
    …<textarea id="contact-message" name="contact[message]" class="…" rows="3" required minlength="10" maxlength="2000" aria-describedby="contact-message-error"></textarea>…
  </div>
  <input id="contact-csrf_token" name="_csrfToken" type="hidden" value="…">
  <button class="…" form="form-contact" type="submit">Send</button>
</form>
```

### What happens on submit

| Posted | `isValid()` | Answer |
|---|---|---|
| subject `other`, no "which" | false | `contact-subject_other: This field is required!` |
| subject empty, message `short` | false | `contact-subject: This field is required!`, `contact-message: Message must have between 10 and 2000 characters. At the moment has 5.` |
| everything filled, email `ana@example.com` | false | `contact-email: Please use a real address.` (from `afterValidation`) |
| everything filled, email `ana@mail.pt` | true | the entity has `name`, `email`, `subject`, `message`. It is saved, the JSON has `clear: true` and the alert. |

To send it without JavaScript, add `$this->ajax(false);` at the top of
`initialize()`. The `if ($this->request->is('ajax'))` branch then never
runs, and the action redirects after saving.

## Things to know

These are behaviours of the current code that are easy to trip on:

- **`add('name', [...])` adds a group**, not an element.
  [Adding elements](#adding-elements) shows the right way.
- **`invalidate()` inside `afterValidation()` does not stop the save.** Also
  set `$event->data('valid', false)`.
- **`'ajax' => false` as an option is ignored.** Call `$this->ajax(false)` in
  `initialize()`.
- **The `<form>` tag of an edit form is fixed after the constructor.** Set
  `ajax`, `action` and `disable` in `initialize()`.
- **`$this->Form->get()` twice for the same form throws.** Keep the instance.
- **`clear` is applied to every AJAX answer that has it**, errors included.
  Set it after a successful save.
- **`{Form->render form=…}` of a form with fieldsets leaves out the form's
  own fields**, the `_csrfToken` and `___timestamp` among them, so the POST
  is refused. Use `{Form->open}{Form->fields}{Form->close}` for such forms.
- **An `id` different from the form name breaks submission.** The fields are
  named `<id>[field]` but the data is read from `<form>`. This applies to
  `flattenData` too: it changes where the data is read from, not the field
  names. To print the same form twice on a page, change the `form` name, not the `id`.
- **A GET form with `flattenData` is always "submitted"** (the query is an
  empty array, not null), so `isValid()` runs on the first display.
- **A post with `$_FILES` and without `allowFiles`** makes `isValid()` false
  with no message on any field.
- **A group's `max` is not checked by the server**, and its string `title` is
  called as a function when a PHP function has that name.
- **Valid fields are written to the entity even when the form is invalid**,
  and so are `_csrfToken` and `___timestamp` when it is valid.
