# JavaScript

The client side of the forms: AJAX submission, validation display, live
validation, change detection, conditional fields, groups of rows, tooltips,
counters, and the components of some elements (date picker, autocomplete,
editor, map, upload). It is plain JavaScript (no jQuery, except the rating
component), built from `frontend/src/js/` into `frontend/dist/`.

The server side of what is described here: [the template helper](helper.md)
(the markup), [Building forms](form.md) (the form's options and the
controller's answers), each element's page under `elements/` (its own
`data-*` options).

- [What to include](#what-to-include)
- [AJAX submission](#ajax-submission)
- [Several submit buttons](#several-submit-buttons)
- [Validation display](#validation-display)
- [Live validation](#live-validation)
- [Change detection and leaving the page](#change-detection-and-leaving-the-page)
- [Conditional fields](#conditional-fields)
- [Tooltip, password, counter](#tooltip-password-counter)
- [Groups of rows](#groups-of-rows)
- [Translatable fields](#translatable-fields)
- [Wizard](#wizard)
- [Components of elements](#components-of-elements)
- [Every `data-*` attribute](#every-data--attribute)
- [Every event](#every-event)
- [Translating the texts of the scripts](#translating-the-texts-of-the-scripts)
- [The `nata.form` API](#the-nataform-api)
- [Known issues](#known-issues)

## What to include

`composer install`/`update` copies `vendor/nataphp/core/frontend/dist/` to the
app's `public/nata/` (the script `scripts/sync-nata-assets.php`; it empties
`public/nata/` first, so keep nothing of your own there). In the layout:

```html
<html lang="{$lang}" data-base-url="{$baseUrl}">
<head>
    <link rel="stylesheet" href="/nata/nata.form.min.css">   <!-- optional: avoids a flash -->
</head>
<body>
    …
    <script src="/nata/nata.min.js"></script>
    <script src="/nata/nata.form.min.js"></script>
</body>
```

| File | Gives | Needed for |
|---|---|---|
| `nata.min.js` | `window.nata` (dom, dialog, notifier, router, i18n…), the gettext globals `__()`, `__n()`, `__x()`, `__d()`…, and an interceptor of every `fetch()`/XHR: sends the `csrfToken` cookie as `X-CSRF-Token`, follows `Nata-Location` redirects, shows the `alerts` of a JSON answer, fires `nata:load` after each answer | every page with forms; load it **before** `nata.form.min.js` |
| `nata.form.min.js` | `window.nata.form` (also `window.nataForm`): everything on this page; initialises itself on `DOMContentLoaded` and again on each `nata:load` | forms |
| `nata.upload.global.min.js` | `window.Upload`, the uploader alone, for an uploader outside a form | only then; the form bundle already has it |
| `nata.pow.min.js` | `window.nata.pow`, the proof of work of the [bot protection](bot-protection.md#in-the-browser) alone | never by hand: `{Form->close}` prints it with a `pow` form; the form bundle already has it |

`<html data-base-url>` is the app's base path (`''` or `/` at the root,
`/myapp` in a folder): every asset below is loaded from
`<base>/nata/…`. `<html lang>` chooses the date picker's language and the
dictionary of the [script texts](#translating-the-texts-of-the-scripts).

### What is loaded by itself

| Asset | Loaded by | When |
|---|---|---|
| `nata.form.min.css` | `nata.form.min.js` | always (a `<link>` is added unless one with the same `href` exists) |
| `nata.groups.min.css` | groups | a `[data-group]` is on the page |
| `nata.notifier.min.css` | `nata.min.js` notifier | an alert is shown |
| `nata.upload.min.css` + `vendor/dropzone/` | upload | an uploader is initialised |
| `nata.editor.min.css` + `vendor/quill/` | editor | a `textarea.form-text-editor` is on the page |
| `vendor/flatpickr/` (+ `l10n/<lang>.js`) | date picker | an `input.form-datetimepicker` is on the page (not on phones with a native date input) |
| `vendor/flexdatalist/` | autocomplete | an `input.flexdatalist` is on the page |
| `/nata/input-mask.min.js` | input mask | an `input.form-input-mask` is on the page; this file is **not** in `dist/`: the app provides it |
| `/vendor/nata/vendor/rateYo/` | rating | a `.form-rating` and jQuery are on the page |
| `nata.wizard.css` | nothing | include it yourself (see [Wizard](#wizard)) |

The core's own CSS (`nata.form`, `nata.groups`, `nata.notifier`, `nata.upload`,
`nata.editor`) is requested with `?v=<hash>`: a hash of `frontend/src/css/form/*.css`
set by the build, so a browser or a CDN fetches it again whenever it changes. The
scripts themselves (`nata.min.js`, `nata.form.min.js`, `nata.upload.global.min.js`)
are included by the application: give them a version too (`?v=` with
`Configure::read('Asset.version')`, as `Form::botTrap()` does, or the file's date), or a cached old script keeps asking for the old CSS.

### Content added later

Every script binds once per element (it marks what it bound), so calling the
initialisation again is safe. It runs again by itself after every answer of
`fetch()`/XHR (`nata:load`, fired by `nata.min.js`) and after an htmx swap. For
HTML you insert yourself:

```js
container.innerHTML = html;
nata.form.init();                       // or document.dispatchEvent(new CustomEvent('nata:load'))
```

## AJAX submission

A `<form class="nata form-ajax">` (the form's `ajax` option, on by default,
see [Building forms](form.md)) is sent with `fetch()` instead of reloading the
page. A form without `form-ajax` is submitted natively; its submit buttons
still get the loading state.

### The request

- **URL and method**: the pressed button's `formaction`/`formmethod`, else the
  form's `action`/`method`, else `POST`.
- **Headers**: `Accept: application/json`, `X-Requested-With: XMLHttpRequest`
  (the Form component answers JSON only to such a request), and
  `X-CSRF-Token` from the cookie (by `nata.min.js`).
- **Body**: the form's fields as JSON (`Content-Type: application/json`),
  with bracket names nested: `post[items][0][qty]` becomes
  `{"post": {"items": [{"qty": "2"}]}}`, `tags[]` an array, a repeated name
  without `[]` keeps the last value (as PHP does). With
  `data-content-type` on the form set to anything but `json`, the body is
  URL-encoded instead. With `GET`, the fields go in the query string.
- **The pressed button**: when it has a `name` and a `value`, they are sent
  too (`<button name="do" value="publish">`).
- **Files**: an `<input type="file">` is not sent in the JSON body. Files go
  through the [upload element](elements/upload.md), which uploads them before
  the form is sent; for a plain file input, use a non-AJAX form
  (`'ajax' => false`) or a button with `data-nata-no-ajax`.

### While it is sent

- the form gets the class `processing`;
- the pressed button shows a spinner and "Please wait..." (its HTML is kept
  and put back); `data-loading-text="…"` on the button gives your own HTML;
- the other submit buttons of the form (inside it, or outside with
  `form="<id>"`) get `disabled` and the class `disabled`;
- `nata:form:before:submit` is fired on the form (the editor copies its text
  to the textarea there; listen to it to change a field before it is read).

If a submit button already has the class `disabled`, the form is not sent.

### The answer

The Form component answers `{"form": {…}}` (see [Building forms](form.md)):

```json
{
  "form": {
    "form": "post",
    "isValid": false,
    "error": null,
    "timestamp": null,
    "clear": false,
    "disable": false,
    "refererUrl": null,
    "elements": {
      "post-title": {"id": "post-title", "error": "Please give a title.", "isValid": false, "value": "", "required": true, "isEmpty": true, "vartype": "string"}
    },
    "groups": {}
  }
}
```

In order:

1. A `Nata-Location` header (what `$this->redirect()` answers to an AJAX
   request), or `"redirect"` in the JSON: the page goes there; nothing else is
   done.
2. `nata:form:after:submit` is fired on the form, with the JSON in
   `detail.data`.
3. A valid answer with `timestamp` updates the hidden `[___timestamp]` field,
   and clears the "leave the page?" state.
4. The errors are shown (see [Validation display](#validation-display)): the
   form's own `error` in its box at the top of the form
   (`[data-nata-form-error]`, written by `{Form->open}`), each field's in its
   field. The page scrolls to the first error.
5. `clear: true` resets the form (and removes the uploaded previews);
   `disable: true` disables every control and submit button.
6. The buttons get back their HTML and state.

`alerts` in the JSON (flash messages) are shown by `nata.min.js`. An answer
that is not JSON or is empty is logged in the console and changes nothing.

### Sending a form from your code

```js
const form = document.getElementById('form-post');
nata.form.submit.send(form);                                    // as if submitted
nata.form.submit.send(form, {url: '/posts/autosave', method: 'POST'});
```

`url` and `method` win over the button's and the form's.

## Several submit buttons

An AJAX form is sent the way the browser would send it for the button that was
pressed (3.1.4), inside the form or outside it (`form="<form id>"`), also when
the form is submitted with Enter:

```smarty
{Form->open form='Posts'}
    {Form->fields}
    <button type="submit" formaction="?do=draft" class="btn">{__('Save draft')}</button>
    <button type="submit" formaction="?do=publish" class="btn btn-primary">{__('Publish')}</button>
    <button type="submit" formaction="/posts/preview" formtarget="_blank" class="btn btn-ghost">{__('Preview')}</button>
{Form->close}

<button type="submit" form="form-posts" formaction="/posts/delete" class="btn btn-error">{__('Delete')}</button>
```

| On the button | Effect |
|---|---|
| `formaction="…"` | sent to that URL instead of the form's `action` |
| `formmethod="get\|post"` | that method; `get` puts the fields in the query string |
| `formtarget="_blank"` (anything but `_self`) | submitted **natively** (no AJAX, no spinner): the answer opens there |
| `data-nata-no-ajax` | submitted natively, in this page (a download, a page that answers HTML) |
| `name` + `value` | sent with the fields |
| `data-loading-text="…"` | the HTML shown while sending |

With the helper: `{Form->button name='save' attrs=['formaction' => '?do=draft']}`.
A form's own `target` (other than `_self`) also keeps the buttons out of the
loading state.

## Validation display

The answer's errors are written into the markup every theme keeps (see
[the helper](helper.md#rendering-a-field-part-by-part)):

| Where | Invalid | Valid |
|---|---|---|
| the control (`#<id>`) | class `is-invalid`, `aria-invalid="true"` | both removed |
| the wrapper (`.<id>`) | class `nata-field--invalid` | removed |
| the error box (`#<id>-error`) | `hidden` removed, class `nata-field-error--visible`; the first message in `[data-nata-form-error-message]` | emptied, class removed, `hidden` (after the closing transition) |
| the closest `.form-group` | class `has-error` | removed |
| a tab (`[data-toggle="tab"][href="#<pane id>"]`) of the pane holding the field | its `<li>` gets `has-error` | (not removed) |
| a group row (`#<row id>`) | class `panel-danger` (and not `panel-default`) | the reverse |
| a wizard step (`ul.form-wizard-steps-list li`), when its `<fieldset>` holds an invalid field or row (see [Wizard](#wizard)) | `has-error` | removed |

Each element's check fires `nata:form:element:before:validation` and
`nata:form:element:after:validation` on its control, with the element's JSON
in `detail.element`.

`nata.form.css` animates the error box open (`.nata-field-error` is a
zero-height grid until `--visible`) and puts a "✕" before the message; its
colour is `--error-color` (or `--danger-color`, else red).

The scripts do not add the theme's invalid classes (`border-red-500`,
`input-error`…) that the server writes on a field shown again with an error.
Style the shared hooks so both look the same:

```css
.nata-field--invalid label { color: var(--color-red-500); }
[aria-invalid="true"] { border-color: var(--color-red-500); }
```

To clear every error of a form: `nata.form.validation.clear(form)`. To show
errors of your own: `nata.form.validation.check(form, {elements: {'post-title': {id: 'post-title', error: 'Taken.'}}})`.

## Live validation

A field is checked with the server when it changes, before the form is sent.
The server side (`liveValidate`, `validateField()`) is in
[src/Form/README.md](../../src/Form/README.md#live-validation-of-a-field) and
[Building forms](form.md).

| Markup (from the PHP options) | Checks |
|---|---|
| `data-live-validate` on the `<form>` (form option `liveValidate`) | every text-like field (`input` that is not checkbox, radio, hidden, file, submit, button; `textarea`) |
| `data-live-validate="true"` on a control (element option) | that field, of any kind; on a list of checkboxes or radios, the `change` of any box |
| `data-live-validate="false"` on a control or an ancestor | never that one |

On `change` (not on each key; a field the user has not changed is never
reported as empty), the whole form is POSTed to its `action` with
`_validate_field=<the field's HTML name>`, without its files. The answer is
shown as after a submit, for that field only; a newer change of the same field
aborts the older request. A failed request or an answer that is not JSON
changes nothing. Read-only and disabled controls are skipped.

## Change detection and leaving the page

With the form option `detectChanges` (`data-detect-changes` on the form, not
`"false"`), the submit buttons are disabled until the data differ from what
was loaded:

- 800 ms after load the form's data are hashed (so components that fill
  fields have had time);
- checkboxes, radios, selects and date pickers are compared on `change`, text
  fields 400 ms after the last key, autocompletes and uploads on their own
  events;
- back to the original data, the buttons are disabled again.

After saving without leaving the page, take the current data as the new
baseline: `nata.form.changes.resetHash(form)`.

The form option `confirmPageLeave` writes `data-confirm-page-leave`; the
scripts then call `nata.dom.confirmPageLeave(changed)` when the data change,
and `confirmPageLeave(false)` after a valid AJAX answer. That function is not
part of `nata.min.js` 3.1.4 (see [Known issues](#known-issues)): define it in
the app, for example:

```js
nata.dom.confirmPageLeave = (on) => {
    window.onbeforeunload = on ? () => true : null;
};
```

## Conditional fields

The element options `showWhen` and `hideWhen` (see [Elements](elements.md))
write a JSON condition on the control:

```html
<input id="f-city" … data-show-when='{"country":{"field":"country","id":"f-country","value":"pt"}}'>
```

| Attribute | Default | Shown when |
|---|---|---|
| `data-show-when` | hidden | the controller's value is one of `value` |
| `data-hide-when` | shown | the controller's value is not one of `value` |

`id` is the controlling element (`#f-country`); `value` a value or a list of
values. The script toggles the class `hidden` on the field's `.form-group`
(Tailwind's `hidden`; without Tailwind, define `.hidden {display: none}`), on
load and on each `change` of the controller. The value read is the
controller's `.value`: a `<select>` or a text input; a list of radios or
checkboxes has no single value. Several conditions on one field each toggle
it, the last evaluated wins.

## Tooltip, password, counter

These listen once on the document, so rows added later work without
re-initialisation.

**Tooltip** (`'tooltip'` on an element, see [Elements](elements.md)): the
server writes `span.nata-tooltip` > `button.nata-tooltip-button` +
`span.nata-tooltip-bubble[role=tooltip]`. CSS shows the bubble on hover and
focus; the script opens and closes it on click or tap (`nata-tooltip--open`),
closes it with Escape (`nata-tooltip--dismissed`), closes the others when one
opens or when the page is clicked elsewhere, and turns it to fit the screen
(`nata-tooltip--below`, `--start`, `--end`). Colours:

```css
.my-form .nata-tooltip { --nata-tooltip-bg: #1e3a8a; --nata-tooltip-color: #fff; --nata-tooltip-gap: 8px; }
```

**Password** (see [elements/password.md](elements/password.md)): a click on
`.btn-nata-form-toggle-show-password` switches the input named by its
`aria-controls` between `password` and `text`, sets `aria-pressed`, swaps the
`aria-label` between `data-label-show` and `data-label-hide`, and swaps the
icons `.nata-form-show-password-icon` / `.nata-form-hide-password-icon`
(`hidden`).

**Counter**: a field with only a maximum length gets
`<span id="<id>-counter" data-nata-counter-for="<id>" data-max="100" data-limit-class="…">0/100</span>`.
On each `input` the count follows the value, counted as the server counts
(characters, a line break is one), and the `data-limit-class` classes are on
while the count is at the maximum. The theme options `counter` and
`lengthHint` are in [the helper](helper.md#theme-options).

## Groups of rows

A group (see [Building forms](form.md)) is rendered by the theme's
`group.tpl` with this contract:

```html
<div id="post-items" data-group="items" data-max="5">
  <div id="post-items-0" class="group-row open">
    <div data-group-toggle data-title-pattern="{product} × {qty}" data-default-title="New item">
      <span class="panel-toggle-title">New item</span>
      <a class="remove" href="#">…</a>
      <span class="group-row-chevron">…</span>
    </div>
    <div data-group-content>…fields…</div>
  </div>
  <button type="button" class="panel-group-add-another">Add item</button>
</div>
```

| Action | What the script does |
|---|---|
| click on `.panel-group-add-another` | clones the row just before it, puts the copy after it, renumbers the copy (`[items][0]` → `[items][1]` in names; `items-0` → `items-1` in ids, `label[for]`, `[data-group-content]` and `[id$="-error"]` ids), empties its fields, resets its title, re-initialises the components, opens it, and hides the button when `data-max` is reached |
| click on `.remove` | asks "Are you sure?" (`nata.dialog.confirm`, else `confirm()`) and removes the row; the last row is not removed but emptied; the add button shows again under `data-max` |
| click on `[data-group-toggle]` | opens the row (`open`) and closes the others of the group: an accordion. Without `open`, `[data-group-content]` is hidden (`nata.groups.css`) |
| `change` of a field of the row | updates the row's title from `data-title-pattern` |

Emptying a copied row: text values become `''`, checkboxes unchecked, a
select's `selected` removed (a select with `data-default-option="…"` gets an
empty option with that text); hidden fields keep their value.

**Dynamic titles**: the group's `title` with `{field}` tokens becomes
`data-title-pattern`; the title shown is the pattern with the row's values,
or `defaultTitle` when every token is empty:

```php
'title' => '{_count|offset:1|prepend:"#"} {product}{qty|prepend:" × "}',
'defaultTitle' => __('New item'),
```

The syntax (`{a.b}`, `separator`, `prepend`, `append`, `scope`, `offset`,
`:pipe:`) is in
[frontend/src/js/form/groups.dynamic-title.md](../../frontend/src/js/form/groups.dynamic-title.md).
A select shows its option's text, a checkbox list the checked labels, a radio
its label (its `<strong>` when it has one).

From code:

```js
const row = document.querySelector('#post-items .group-row:last-of-type');
const copy = nata.form.groups.add(row, true);    // true: scroll to it
nata.form.groups.remove(copy);
```

Every step fires an event on the `[data-group]` element (see
[Every event](#every-event)); components of the core use them to rebuild
themselves in the copy, and you can too:

```js
document.getElementById('post-items').addEventListener('nata:form:group:after:add', (e) => {
    e.detail.newRow.querySelector('input')?.focus();
});
```

## Translatable fields

A translatable element renders one `.form-lang-container[data-lang-code]` per
language. The script puts a bar of buttons before them
(`div.translation-controls` > `button[data-lang-code]` with a flag and the
language name, `.active` on the current one) and shows one language at a
time: the page's `<html lang>` if the field has it, else the first. The other
containers get `form-control-translate-hidden`. The language name is the
`placeholder` of the field inside the container, else the code. New group rows
get their own bar.

## Wizard

The core 3.x has no wizard script: the step markup and step switching are the
app's. What it provides:

- `nata.wizard.css` (include it: it is not loaded by itself): `form.form-wizard`
  shows only the step `fieldset.active`; the step list `ul.form-wizard-steps-list`
  (`li.active`, `li.done`, `li.stepped`, `.step-index`, `.step-title`,
  `.step-description`); the navigation `.form-wizard-nav`;
- validation: after each AJAX answer, each `li` of the step list gets
  `has-error` when the `<fieldset>` at the same index holds a field with an
  error (`.nata-field--invalid`) or a group row in error (`.panel-danger`);
  otherwise the class is removed.

The steps are the `<fieldset>`s the template writes (the form has no
fieldsets since 3.2, see [grouping fields](form.md#grouping-fields)). Both
the CSS and the script take `fieldset:not(.form-group)`, so a field's own
`<fieldset>` (a list of checkboxes or radios with `'groups' => 'fieldset'`)
is neither a step nor hidden. This is the current behaviour, not a finished
wizard: a better solution is still to be designed.

## Components of elements

Each starts on the markup its element writes; the options are on the
element's page.

| Component | Starts on | Library | Page |
|---|---|---|---|
| date picker | `input.form-datetimepicker` | flatpickr (lazy) | [date](elements/date.md), [datetime](elements/datetime.md), [time](elements/time.md) |
| autocomplete | `form.nata input.flexdatalist` | flexdatalist (lazy) | [autocomplete](elements/autocomplete.md) |
| editor | `textarea.form-text-editor` | Quill (lazy) | [editor](elements/editor.md) |
| map | `input.form-control-location-map` | Google Maps (`nata.script('gmaps')`, key from `<meta name="google-maps-api-key">`) | [location](elements/location.md) |
| input mask | `input.form-input-mask` | InputMask (`/nata/input-mask.min.js`) | element pages that use it |
| rating | `.form-rating` | RateYo, needs jQuery | [rating](elements/rating.md) |
| upload | `.form-file-uploader` | Dropzone (lazy) | [upload](elements/upload.md) |
| visual options | `input[data-image]`, `input[data-color]` (radio/checkbox) | none | [radio](elements/radio.md), [checkbox](elements/checkbox.md) |
| colour picker | `input[data-nata-color]` | none | [color](elements/color.md) |

Behaviour worth knowing at page level:

- **Date picker**: `data-min-date`/`data-max-date` can be a selector
  (`#post-start`): the picker then reads that field's value each time it
  opens, which links a start and an end date. On phones and tablets with a
  native date input, flatpickr is not loaded; `input[type=date]` values are
  normalised to `Y-m-d`. A theme with `'datePicker' => false` uses the
  browser's inputs everywhere. The control just before the input (an addon
  button) opens the picker. `nata:form:datetime:init` is fired on `document`
  when pickers are ready.
- **Editor**: Quill replaces the textarea and writes back to it on each change
  and before an AJAX submit. With `data-editor-toolbar` the toolbar is the
  core's accessible one (see [elements/editor.md](elements/editor.md)).
- **Map**: dispatch `nata:location:update` with `{lat, lon}` on the address
  input to move the marker and fill the address.
- **Upload**: standalone use, events and options in
  [elements/upload.md](elements/upload.md).

## Every `data-*` attribute

Attributes the scripts read (the core writes most of them; those you may set
yourself are in bold).

| Attribute | On | Effect | File |
|---|---|---|---|
| `data-base-url` | `<html>` | base path of every asset and dictionary | `form.js`, components, `i18n.js` |
| `lang` | `<html>` | date picker locale, current language of translatable fields, script dictionary | `datetime.js`, `translate.js`, `i18n.js` |
| `class="nata"` | `<form>` | the scripts take the form (submit, live validation, change detection, autocomplete, editor sync) | `submit.js`… |
| `class="form-ajax"` | `<form>` | sent with `fetch()` | `submit.js` |
| **`data-content-type`** | `<form>` | `json` (default): JSON body; anything else: URL-encoded | `submit.js` |
| `data-detect-changes` | `<form>` | change detection (not when `"false"`) | `changes.js` |
| `data-confirm-page-leave` | `<form>` | calls `nata.dom.confirmPageLeave()` on changes | `changes.js` |
| `data-live-validate` | `<form>` | live validation of every text-like field | `livevalidation.js` |
| `data-live-validate="true\|false"` | control (or ancestor for `false`) | live validation of that field on / off | `livevalidation.js` |
| **`formaction`, `formmethod`, `formtarget`** | submit button | where and how the form is sent; a `formtarget` other than `_self` submits natively | `submit.js` |
| **`data-nata-no-ajax`** | submit button | submits natively | `submit.js` |
| **`data-loading-text`** | submit button | HTML shown while sending | `submit.js` |
| **`form="<id>"`** | submit button outside the form | belongs to that form (states, formaction…) | `submit.js`, `changes.js` |
| `data-nata-form-error-message` | `span` in `#<id>-error` | receives the message | `validation.js` |
| `data-toggle="tab"` + `href="#<pane>"` | tab link | marked `has-error` when its pane has an error | `validation.js` |
| `data-show-when`, `data-hide-when` | control | JSON condition, see [Conditional fields](#conditional-fields) | `showwhen.js` |
| `data-nata-counter-for`, `data-max`, `data-limit-class` | counter `span` | the control counted, the maximum, the classes at the limit | `counter.js` |
| `aria-controls`, `data-label-show`, `data-label-hide` | `.btn-nata-form-toggle-show-password` | the password input, the button's labels | `password.js` |
| `data-group`, `data-max` | group container | the group's name (renumbering), the maximum of rows | `groups.js` |
| `data-group-toggle`, `data-group-content` | row header, row body | accordion | `groups.js`, `nata.groups.css` |
| `data-title-pattern`, `data-default-title` | row header | dynamic title | `groups.js` |
| `data-default-option` | `<select>` in a row | text of the empty option of a new row | `groups.js` |
| `data-lang-code` | `.form-lang-container` | its language | `translate.js` |
| `data-format`, `data-min-date`, `data-max-date` | `input.form-datetimepicker` | flatpickr format, limits (a date or a selector) | `datetime.js` |
| `data-relatives` | `input.flexdatalist` | related fields, renumbered in new rows | `autocomplete.js` |
| `data-add-new-url`, `data-multiple` | `input.flexdatalist` | "add new" dialog (URL of its form), multiple values | `autocomplete.js` |
| `data-editor-toolbar` | `textarea.form-text-editor` | JSON toolbar configuration | `editor-toolbar.js` |
| `data-upload-token`, `data-upload-accept`, `data-upload-max-size`, `data-upload-store` | `textarea.form-text-editor` | image upload of the editor | `editor-toolbar.js` |
| `data-zoom`, `data-inline`, `data-marker-position`, `data-autocomplete` | `input.form-control-location-map` | map zoom, inline or dialog, marker, address autocomplete | `location.js` |
| `data-location-geolocation`, `data-location-toggle`, `data-location-map-for`, `data-location-confirm` | map buttons and container | "my position", show/hide, mount point, confirm | `location.js` |
| `data-*` (all) | `input.form-input-mask` | InputMask options | `mask.js` |
| `data-*` (all) | `.form-rating` | RateYo options (`data-read-only`) | `rating.js` |
| `data-image`, `data-color` | radio/checkbox | builds visual panels | `visualoptions.js` |
| `data-nata-color`, `data-swatches` | `input` | colour picker, its swatches (JSON list) | `colorpicker.js` |
| `data-*` (all), `data-upload-token`, `data-clickable`, `data-param-name` | `.form-file-uploader` | uploader options ([elements/upload.md](elements/upload.md)) | `Upload.js` |

The scripts also write some: `data-submit-bound`, `data-changes-bound`,
`data-datahash`, `data-live-validate-bound`, `data-original-html`,
`data-editor-sync-bound`, `data-group-editor-bound` (markers; leave them alone).

## Every event

All are `CustomEvent`s that bubble, so you can listen on `document`.

| Event | On | When | `detail` | File |
|---|---|---|---|---|
| `nata:load` | `document` | after every `fetch()`/XHR answer, after an htmx swap; the forms re-initialise | | `nata.js` |
| `nata:form:before:submit` | `<form>` | an AJAX submission is about to be sent (not cancelable) | `{options}` | `submit.js` |
| `nata:form:after:submit` | `<form>` | its JSON answer arrived (not on a redirect, not on an empty answer) | `{data}` | `submit.js` |
| `nata:form:element:before:validation` | control | before its state is updated from an answer | `{element}` | `validation.js` |
| `nata:form:element:after:validation` | control | after | `{element}` | `validation.js` |
| `nata:form:group:init` | `[data-group]` | the groups were (re)initialised | | `groups.js` |
| `nata:form:group:before:add` | `[data-group]` | a copy of a row was made, before it is inserted | `{newRow}` | `groups.js` |
| `nata:form:group:reset` | `[data-group]` | the copy was inserted, renumbered and emptied (also when the last row is emptied instead of removed) | `{newRow}` | `groups.js` |
| `nata:form:group:after:add` | `[data-group]` | the new row is ready and open | `{newRow}` | `groups.js` |
| `nata:form:group:before:remove` | `[data-group]` | a row is about to be removed | `{row, count}` | `groups.js` |
| `nata:form:group:after:remove` | `[data-group]` | it was removed | `{row, count}` (rows left) | `groups.js` |
| `nata:form:group:before:clone` | `[data-group]` | before a row is copied | `{row}` | `groups.js` |
| `nata:form:group:after:clone` | `[data-group]` | after | `{row, newRow}` | `groups.js` |
| `nata:form:group:before:clear` | `[data-group]` | before the copy's fields are emptied | `{newRow}` | `groups.js` |
| `nata:form:group:after:clear` | `[data-group]` | after | `{newRow}` | `groups.js` |
| `nata:form:group:before:increment` | `[data-group]` | before the copy is renumbered | `{newRow, groupName, index}` | `groups.js` |
| `nata:form:group:after:increment` | `[data-group]` | after | `{newRow, groupName, index}` | `groups.js` |
| `nata:form:datetime:init` | `document` | date pickers were created | | `datetime.js` |
| `nata:location:update` | map input | dispatch it to move the marker (also used by "my position") | `{lat, lon}` | `location.js` |
| `nata:form:upload:change` | uploader | files added, removed, sorted, sent… (used by change detection) | `{type}` | `Upload.js` |
| `nata:upload:before:init`, `nata:upload:after:init` | uploader | Dropzone is mounted | `{}`, `{reused}` | `Upload.js` |
| `nata:upload:before:upload`, `nata:upload:after:upload` | uploader | a file is sent / done | `{file}` | `Upload.js` |
| `nata:upload:success`, `nata:upload:error` | uploader | a file was stored / refused | `{file, repository}`, `{file, error}` | `Upload.js` |
| `nata:upload:state:change` | uploader | `idle`/`ready`/`uploading`/`destroyed` | `{from, to, reason}` | `Upload.js` |

The autocomplete library fires its own `init:flexdatalist`,
`change:flexdatalist` and `addnew:flexdatalist` on the input.

Example: after a valid save that stays on the page, the saved data become the
baseline of change detection.

```js
document.addEventListener('nata:form:after:submit', (e) => {
    if (e.detail.data.form?.isValid) {
        nata.form.changes.resetHash(e.target);
    }
});
```

## Translating the texts of the scripts

The scripts write a few texts of their own ("Please wait...", "Are you
sure?", "Show map", the editor's button labels, the uploader's messages…).
They go through `window.__()` (from `nata.min.js`), with an English fallback
when it is missing:

1. write them in the app's `.po` catalogues like any other text;
2. generate the dictionaries with the `generate_i18n_js` command
   (`public/i18n/<code>.js` and `public/i18n/languages.json`);
3. the page's `<html lang>` picks the dictionary: `pt-PT` gets `pt-PT.js`, or
   `pt.js` when only that exists (no 404: `languages.json` says which exist).
   A `<script src="/i18n/pt.js">` already on the page is used at once.

In your own scripts use the same functions: `__('Saved.')`,
`__('%d files', [n])`, `__n('%d file', '%d files', n, [n])`,
`__x('verb', 'Order')`, `__d('admin', 'Users')`.

## The `nata.form` API

`window.nata.form` (also `window.nataForm`):

| Call | Does |
|---|---|
| `nata.form.init()` | binds everything on the page not bound yet |
| `nata.form.components.init()` | only the components (date, autocomplete, upload, editor, rating, mask, map, visual options) |
| `nata.form.submit.send(form, {url, method})` | sends a form by AJAX |
| `nata.form.validation.check(form, json.form)` / `.clear(form)` | shows / clears errors |
| `nata.form.livevalidation.validate(form, control)` | checks one field now (a Promise) |
| `nata.form.changes.resetHash(form)` | the current data become the baseline |
| `nata.form.groups.add(row, scroll)` / `.remove(row)` / `.confirmRemove(button)` | rows |
| `nata.form.groups.dynamicTitle.process(rows)` | recomputes titles |
| `nata.form.tooltip.open(tip)` / `.close(tip)` / `.closeAll()` | tooltips (`tip` is the `.nata-tooltip`) |
| `nata.form.password.toggle(button)` | shows or hides a password |
| `nata.form.counter.update(control)` | updates a counter after setting a value by code |
| `nata.form.translate.field.show(el)` / `.hide(el)` | a language of a translatable field |

Setting a value by code fires no event: after `input.value = 'x'`, call
`counter.update(input)` or dispatch `change` (`input.dispatchEvent(new Event('change', {bubbles: true}))`)
for conditional fields, live validation and change detection.

## Known issues

As of 3.1.4:

- `nata.dom.confirmPageLeave` does not exist in `nata.min.js`: a form with
  both `detectChanges` and `confirmPageLeave` throws on its first change.
  Define the function in the app (see
  [Change detection](#change-detection-and-leaving-the-page)).
- In a new group row, only names, ids, `label[for]` and the error box id are
  renumbered: the counter, description, tooltip and `-label` ids, the
  `aria-describedby`/`aria-labelledby`/`aria-controls` that point to them,
  `data-nata-counter-for` and the wrapper's id class keep the first row's. A
  counter or a password button in a copied row acts on the first row's
  field, and the invalid state of the copy's wrapper is not shown.
- Emptying a copied row sets the `value` of its radios to `''` (they are not
  unchecked): avoid radios in repeatable groups, or reset them in
  `nata:form:group:after:clear`.
- The `processing` class stays on the form when the answer is a redirect or
  not JSON.
- `nata.wizard.css` is not loaded by any script.
