# Forms (3.0)

This file is the architecture of the forms. The developer guide, with the
reference of every element, the template helper, the JavaScript and
recipes, is in [docs/form/](../../docs/form/README.md).

A form has three parts, each with one job:

| Part | Job | Where |
|---|---|---|
| **Form / Element** | name, value, validation, options, semantic attributes (`required`, `maxlength`, `inputmode`, `autocomplete`, `rows`…) | `App\Form\*` classes |
| **Widget** | the control alone (`<input>`, `<select>`, a list of checkboxes…), written in PHP with `Nata\Utility\Html` | `Nata\Form\Widget\*` |
| **Theme** | the classes of each control and the markup around it (label, description, error, rows, groups) | `Form.themes.<name>` config + `templates/Form/<name>/*.tpl` |

A form class says *what* is asked and how it is validated. It does not say
how it looks: no theme, layout, column size or design classes.

## 1. What changes from 2.x

Removed (an exception names the replacement when they are used):

| 2.x | 3.0 |
|---|---|
| `Form::theme()`, `'theme'` in a form's config | `Configure::write('Form.theme', 'daisyui')` for the app, `{Form->open theme=…}` for one form |
| `Form::layout()`, `Form::columnSize()`, `'columnSize'` on an element | `{Form->open layout='horizontal'}`, `{Form->field … layout=…}`; label width is the theme's `horizontal.tpl` |
| `'template' => 'x'` on an element | `'widget' => 'x'` (the control) or `'layout' => 'x'` (the whole field), see 4 and 5 |
| `'labelAsPlaceholder' => true` | render option `label='placeholder'` (or the element option `'label' => …` plus `'placeholder' => …`) |
| `templates/Form/<theme>/element/*.tpl` and `default.tpl` | `field.tpl` (one template for every field) and, only for custom controls, `widget/<name>.tpl` |
| the `bootstrap`, `bootstrap4` and `bootstrap5` themes | removed; the core ships `nata` and `daisyui` |
| `form-control`, `btn btn-primary`… added by PHP when an element has no class | the theme's class map |
| `{Form->render field=… add_class=…}`, `fields=`, `types=`, `first=`, `buttons=` | `{Form->field}`, `{Form->control}`, `{Form->fields}`, `{Form->buttons}`; `render field=`/`add_class=` still work in 3.0 and trigger `E_USER_DEPRECATED` |
| `Attributes::consumeClass()` | gone: rendering never changes the element |

Unchanged: form classes, `FormRegistry`, validation, `isValid()`, `toArray()`,
options and groups as data, the JSON sent to `nata.form.js`.

Form fieldsets were removed in 3.2: `addFieldset()`, `fieldsets()` and
`{Form->fieldset}` throw a `FormException`, and the JSON has no `fieldsets`
key. Group the fields in the template instead: a `<fieldset>` around
`{Form->fields names=…}` ([Building forms](../../docs/form/form.md#grouping-fields)).

## 2. Themes

A theme is a class map plus a few templates:

```php
// config/bootstrap.inc.php
Configure::write('Form.theme', 'junta');                // the app's default theme

Configure::write('Form.themes.junta', [
    'extends' => 'nata',          // templates and classes not given here come from 'nata'
    // 'plugin' => 'Site',        // a plugin's theme: its templates in plugins/Site/templates/Form/junta/
    'classes' => [
        'field'       => 'field-group',
        'label'       => 'field-label',
        'required'    => 'field-required',
        'description' => 'field-description',
        'error'       => 'field-error',
        'input'       => 'field',
        'textarea'    => 'field field-textarea',
        'select'      => 'field field-select',
        'checkbox'    => '',
        'radio'       => '',
        'choice'      => 'field-checkbox',
        'invalid'     => '',
        'button'        => 'button',
        'button.submit' => 'button button-primary',
    ],
]);
```

The core themes `nata` and `daisyui` are defined the same way; an app can
change only some keys: `Configure::write('Form.themes.daisyui.classes.input', 'input input-sm w-full')`.

### Class keys

| Key | On |
|---|---|
| `field` | the field wrapper (`field.tpl`) |
| `label`, `required`, `optional`, `description`, `error` | the parts of the field (`optional`: the "(optional)" cue) |
| `head` | the head of the field: the label and the tooltip button (`.nata-field-head`, a flex row of the core) |
| `tooltip.button`, `tooltip.bubble` | added to the core's tooltip (`.nata-tooltip-button`, `.nata-tooltip-bubble`); `tooltip` alone goes to both |
| `input` | text-like `<input>`s (text, email, password, number, date, time, url, search, tel, decimal…) |
| `input.<type>` | one type only (`input.color`, `input.range`, `input.file`); falls back to `input` |
| `textarea`, `select` | |
| `checkbox`, `radio`, `toggle` | the `<input>` of each option (`toggle`: a switch) |
| `segmented`, `segmented.option`, `segmented.input` | the segmented control: the group, the `<label>` of each option (styled with `has-[:checked]`), the radio (`sr-only`) |
| `choice` | the `<label>` around each option; `choice.inline` added when the element is inline |
| `choice.label`, `choice.description` | the option's text and help line |
| `group` | the wrapper when there are addons (prepend/append); `addon`, `addon.button` the addons; `grouped` added to the control |
| `password.group`, `password.toggle` | the password's wrapper (`relative`) and its show/hide button |
| `invalid` | added to the control when it has an error |
| `button`, `button.submit`, `button.link` | buttons |
| `formError` | the box of the form's own error (`$form->error()`), at the top of the form |
| `invalidLabel` | added to the label of a field with an error (`nata`: `text-red-500`; `daisyui`: none) |
| `botTrap` | added to the bot trap's box (`nata-hp`), to hide it with the theme's CSS on a page whose Content-Security-Policy blocks inline styles |

The classes of the `nata` and `daisyui` themes are in
`src/Form/Theme.php`: an app that builds its CSS with Tailwind scans it too,
or the classes it does not use itself are missing:

```css
@source "../vendor/nataphp/core/src/Form/Theme.php";
```

Behaviour hooks are written by the core whatever the theme says, so the
JavaScript works in every theme: `form-group` and the field id on the wrapper,
`nata-field--invalid`, the error container `#<id>-error.nata-field-error`
with `[data-nata-form-error-message]`, `form-lang-container`,
`form-text-editor`, `form-file-uploader`, `flexdatalist`, `form-datetimepicker`…

### Templates of a theme

`templates/Form/<theme>/` (the app's folder first, then, for a theme with
`'plugin' => '<Plugin>'`, the plugin's `templates/Form/<theme>/`, then the
core's, then the theme it `extends`). The app can so replace any template of
a plugin's theme. `Renderer::template('row')` gives the path of one for
the theme being rendered, and throws a `FormException` when the theme has none:

| Template | What |
|---|---|
| `field.tpl` | one field: label, control, description, error. The default layout. |
| `horizontal.tpl` | the same, label beside the control |
| `<layout>.tpl` | any other layout an app defines (`'layout' => 'checkbox_described'`) |
| `row.tpl`, `group.tpl` | rows of a group, repeatable groups (as in 2.x) |
| `widget/<name>.tpl` | optional: a control written in Smarty instead of PHP (see 5) |

### `field.tpl` contract

The template gets `$field` (an array; every string is already escaped, print
it as is) and `$element` (escape hatch):

| Key | Value |
|---|---|
| `$field.id` | the control's id |
| `$field.class` | wrapper classes, hooks included: `form-group <id> [nata-field--invalid] <theme field> <option field_class>` |
| `$field.label` | label HTML, or `''` when there is none |
| `$field.labelTag`, `$field.labelAttrs` | `label` + `for="<id>"` for a labelable control; `span` + `id="<id>-label"` otherwise: a list of checkboxes/radios (then a `role="group"`) and any widget that is not a form control (`upload`, `rating`, `editor`, or a theme widget that says so, see 5). The core puts `aria-labelledby="<id>-label"` on such a control. |
| `$field.labelClass` | theme `label`, the Label's `class`, `nata-sr-only` when hidden (`$field.labelHidden`) |
| `$field.optionalCue`, `$field.optionalClass` | the cue of a field that is not required, or `''`; `nata-label-optional` + theme `optional` |
| `$field.required` | bool: show the required cue. True when the element is required, or when `showRequired` (element) / `show_required` (render) says so without validating it, e.g. a file needed only on a new record. `$field.requiredCue` the cue (`*`), `$field.requiredClass` theme `required` |
| `$field.tooltip` | text or `''` |
| `$field.tooltipHtml` | the core's tooltip, or `''`: a `<button>` with the icon and the bubble (`role="tooltip"`, id `$field.tooltipId`, which is in the control's `aria-describedby`). No CSS framework: `nata.form.css` and `nata.form.js` show it on hover and focus, open and close it on click or tap, close it with Escape and turn it to fit the screen; colours by `--nata-tooltip-bg`, `--nata-tooltip-color`. Put it **next to** the label, not inside a `<label>` (a button there is invalid HTML and its click goes to the control); in a `<legend>` it can go inside. |
| `$field.headClass` | `nata-field-head` + theme `head` |
| `$field.control` | the control's HTML (already has `aria-describedby`, `aria-invalid`, `required`) |
| `$field.description`, `$field.descriptionId`, `$field.descriptionClass` | |
| `$field.error`, `$field.errorId`, `$field.errorClass` | `errorClass` already has `nata-field-error[ nata-field-error--visible]` |
| `$field.invalid` | bool. Give the error box `hidden` when it is false (`{if !$field.invalid} hidden{/if}`): an empty box then takes no room, with or without the core CSS, and the JavaScript removes and sets it as it shows and clears the message |
| `$field.widget` | the widget's name (`input`, `select`…), for small variations |

```smarty
{* templates/Form/junta/field.tpl *}
<div class="{$field.class}">
    {if $field.label || $field.tooltipHtml}
        <div class="{$field.headClass}">
            {if $field.label}<{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass}">{$field.label}{if $field.required}<span class="{$field.requiredClass}" aria-hidden="true"> {$field.requiredCue}</span>{/if}</{$field.labelTag}>{/if}
            {$field.tooltipHtml}
        </div>
    {/if}
    {if $field.description}<p id="{$field.descriptionId}" class="{$field.descriptionClass}">{$field.description}</p>{/if}
    {$field.control}
    <p id="{$field.errorId}" class="{$field.errorClass}"{if !$field.invalid} hidden{/if}><span data-nata-form-error-message>{$field.error}</span></p>
</div>
```

The error container must always be there (empty when valid): `nata.form.js`
fills it after an AJAX submission.

## 3. Rendering in a template (View helper)

```smarty
{Form->open form='Users'}                               {* theme and layout from Form.theme *}
{Form->open form='Users' theme='daisyui' layout='horizontal' class='space-y-4' attrs=['data-x' => 1]}

{Form->field name='email'}                              {* the whole field *}
{Form->field name='name' class='input-lg'}              {* classes added to the theme's *}
{Form->field name='bio' attrs=['rows' => 6] label='Sobre si'}
{Form->field name='q' label='placeholder'}              {* label as placeholder *}
{Form->field name='terms' layout='checkbox_described'}
{Form->field name='status' replace_class=true class='select select-ghost'}

{Form->control name='status'}                           {* the control only *}
{Form->label name='status'}  {Form->error name='status'} {* for hand-made layouts *}

{Form->fields}                                          {* every field not yet rendered in this form *}
{Form->fields names='name,email'}
{Form->group name='staff_entries'}
{Form->buttons}  {Form->button name='submit' class='w-full'}
{Form->element name='email' assign=el}                  {* the Element, escape hatch *}
{Form->close}                                           {* hidden fields not yet rendered, CSRF token, </form> *}

{Form->render form='Users'}                             {* the whole form, open to close *}
```

`name` finds an element of the form or of a group row (`group.0.field`).

### Render options

`field`, `control` and `fields` take them; they apply to that render only and
never change the element (rendering twice gives the same HTML):

| Option | |
|---|---|
| `class` | added to the theme's class of the control |
| `replace_class` | `true`: `class` replaces the theme's class instead |
| `attrs` | extra attributes of the control (`class` inside is added as `class`) |
| `label` | text, `false` (none) or `'placeholder'` |
| `description` | text or `false` |
| `placeholder` | |
| `layout` | `default` (`field.tpl`), `horizontal`, any `<layout>.tpl` of the theme, or `false` (the control only, as in 2.x) |
| `field_class` | added to the wrapper |
| `widget` | another widget for the control (`toggle` for a checkbox…) |
| `widget_options` | values for the widget that are not HTML attributes (merged over the element's `widgetOptions`) |
| `show_required` | show the required cue without validating it (bool) |
| `theme` | another theme for this field |

Precedence, lowest first: theme classes, element `attrs` (form class), render
options.

`group` takes them too and passes them to every field inside
(`{Form->group name='items' class='input-sm'}`); a field's own options win.
`buttons`/`button` take `class`, `replace_class` and `attrs`.

### 2.x calls

`{Form->render field=…}` (and `fields=`, `group=`, `button=`, `types=`) and
`add_class=` still work, as `field`/`fields`/`group`/`buttons` and `class`,
and raise `E_USER_DEPRECATED` once per template. `{Form->render fieldset=…}`
and `{Form->get fieldset=…}` throw a `FormException` (no form fieldsets since
3.2); `{Form->open fieldset=…}` and `{Form->close fieldset=…}` still write a
bare `<fieldset>` and `</fieldset>`.
`{Form->render form=…}` alone, the whole form, is not deprecated.
`{Form->get}`, `{Form->has}` and `{Form->refererUrl}` are unchanged.

### Per opening

What the helper remembers belongs to each `{Form->open}` … `{Form->close}`,
not to the form's name: the fields already rendered and the hidden fields are
counted per opening. Two forms of the same page with a field of the same name
both get it (NATAPHP-26), and the same form opened twice gets its hidden
fields twice.

A form with [bot protection](#7-bot-protection) gets its trap from
`{Form->close}` (or `{Form->all}`), once per form shown. A form with its own
`<form>` markup prints `{$form->botTrap()}` inside it.

Every form with method POST, AJAX or not, gets its `_csrfToken` (a form sent
without JavaScript is a native POST and needs it too); `FormComponent::get($form, ['csrfToken' => false])`
leaves it out. The token is a read-only hidden field: its value never comes
from the request.

### Attributes

- `attrs` (element or render) wins over what the core generates; `false` or
  `null` for an attribute that is not `data-*` **removes** it
  (`attrs=['maxlength' => false]`). A `data-*` attribute keeps `false` as the
  string `"false"`, which the scripts read.
- `<form>` always has `novalidate`: the constraint attributes are there for
  CSS and keyboards, the browser does not block a native POST; the messages
  are the server's.
- In a list of checkboxes `required` is never put on each `<input>` (the
  browser would ask for all of them).
- `pattern` comes out only when the PHP rule is a regular expression anchored
  with `^…$`, with no flags but `u`, and without PHP-only syntax (`(?P<`,
  atomic/possessive groups, inline modifiers, `\A`, `\z`, `\Z`); otherwise
  only the server checks it.
- A theme can leave out a generated constraint for all its forms:
  `'constraints' => ['maxlength' => false]` (e.g. text with a character
  counter, where a cut paste would go unnoticed).
- Hints of the length rules, per theme: a field with only a maximum shows a
  counter (`37/100`); `'counter' => false` in the theme shows the sentence
  "Maximum length of 100 characters" instead. `'lengthHint' => false` leaves
  out every automatic length sentence (maximum, minimum, range, exact), not
  the counter nor a description of the element or the render. For no hint
  at all: `'counter' => false, 'lengthHint' => false`, and a counter widget
  only where the limit is short and matters.
- Dates, per theme: `'datePicker' => false` renders date, datetime and time
  fields as the browser's own inputs (`type="date"`, `"datetime-local"`,
  `"time"`), without the JavaScript picker, with the value, `min` and `max`
  in the browser's format (`Y-m-d`, `Y-m-d\TH:i`, `H:i`); `dateFormat` stays
  the app's. An element's `'datePicker' => true|false` wins over the theme.
- Order of the attributes, fixed: `id`, `name`, `type`, `value`, `class`,
  the element's and render's other attributes, constraints (`required`,
  `minlength`, `maxlength`, `min`, `max`, `step`, `pattern`), `aria-*`,
  `data-*`.

### Live validation of a field

`'liveValidate' => true` on an element (or on the form, for all its text-like
fields) checks the field with the server when it changes (on `change`/`blur`,
not on each key; not "required" on a field not touched yet). The script sends
the whole form (other fields count: conditional `required`, ranges, group
rows) with `_validate_field=<name>`. The action runs as usual, so the form
is built with the same data, options and permissions as on a submit (not a
middleware: it would see a form without the controller's context, before the
authentication). `$form->isValid()` then validates only that element, never
calls its callback and returns false; the Form component answers that
element's JSON, shown as after a submit. CSRF is checked as on a submit. An
action with side effects before `isValid()` (or after it fails: a flash
message) has them here too: skip them with `if ($form->validateField())`. The
simple rules are
already in the constraint attributes; this is for what only the server knows
(an email already registered, a fiscal ID, a rule with the database).

Markup: the form gets `data-live-validate`; an element's own `liveValidate`
gives `data-live-validate="true"` (any kind of field: a select, a list of
checkboxes) or `"false"` (never that one). The name sent is the field's HTML
name (`post[email]`, `post[items][0][qty]`, `post[title][pt]`); the server
finds the element of the form or of a group row. A form's
`afterValidation()` runs too, so an error it adds (`$this->invalidate()`)
reaches the answer. Files are not sent; only the last answer of a field is
shown.

### Responses

The Form component answers JSON only to an AJAX request (`X-Requested-With:
XMLHttpRequest` or `Accept: application/json`); a form submitted natively
gets the page as HTML, with the errors in it.

### Several submit buttons

An AJAX form is sent the way the browser would send it for the button that
was pressed, inside the form or outside it (`form="id"`):

- `formaction` and `formmethod` on the button replace the form's `action`
  and `method` ("Save draft" and "Publish" to different URLs, a "Delete"
  button outside the form). With `formmethod="get"` the fields go in the
  query string.
- A button with a `formtarget` other than `_self` ("Preview" in another
  tab), or with `data-nata-no-ajax`, is left to the browser: the form is
  submitted natively, without AJAX and without a loading spinner.

```html
<button type="submit" formaction="?do=draft">{__('Save draft')}</button>
<button type="submit" formaction="?do=publish">{__('Publish')}</button>
<button type="submit" formaction="/news/preview" formtarget="_blank">{__('Preview')}</button>
```

## 4. Elements

The element keeps the semantics:

```php
$this->add([
    'name' => 'email',
    'element' => 'email',
    'label' => __('Email'),
    'required' => true,
    'attrs' => ['autocomplete' => 'email'],          // semantic attributes
    'description' => __('We never share it.'),
]);

$this->add([
    'name' => 'featured',
    'element' => 'checkbox',
    'options' => ['@valueAsKey' => true, 1 => __('Featured on the home page')],
    'widget' => 'toggle',                             // a different control by default
    'layout' => 'checkbox_described',                 // a different field template by default
]);
```

`widget` and `layout` on an element are defaults; the helper's options win.

Choices drawn differently, same element and same posted values:

- `'widget' => 'toggle'` on a **yes/no** (a radio of two options, as
  `yesno`): one switch named by the field's label; on sends the first option,
  off the second, so "no" is an answer. On checkboxes, each box is a switch.
- `'widget' => 'segmented'` on a **radio**: the options side by side as
  buttons (`role="radiogroup"`), still radios underneath, so it works without
  JavaScript and with the keyboard.

`'widgetOptions' => [...]` carries values for the widget that are not HTML
attributes (a button text, an icon, the current file); they reach the widget
as `$options` and never the markup. `'showRequired' => true` (or a callable
`fn ($element) => bool`) shows the required cue without the `required` rule.

The element's rules become the browser's constraint attributes, so the
browser and CSS (`:user-invalid`) know them too; the server still validates
everything: `required`, `minlength`/`maxlength` (from `minLength`,
`maxLength`, `length`, `between` on text), `min`/`max`/`step` (number, range,
date, time), `pattern` (from `match` when it is a regular expression the
browser understands), `type`/`inputmode` from the element. An attribute set
in `attrs` wins.
`'attrs' => ['class' => …]` still works and is added after the theme's class,
but design classes belong to the theme or the template.

### Label

Every element has a `Nata\Form\Label` (`$element->label()`, never null; its
text with `(string)`). It says what the label shows; the renderer picks its
tag from the control (`<label for>`, a `<legend>` in a fieldset, a `<span
id>` named by `aria-labelledby` for a group or an upload).

```php
'label' => __('Name'),                                 // the text
'label' => false,                                      // no label
'label' => fn ($element, $row) => …,                   // the text, when read
'label' => ['text' => __('Price'), 'suffix' => '(€)', 'tooltip' => __('VAT included')],
'label' => new Label([...]),                           // a Label made elsewhere
'label.text' => __('Email'), 'label.suffix' => __('(work)'),  // dot notation
'label' => __('Name'), 'label.suffix' => __('(optional)'),    // the text, and more
$element->label()->text(__('Name'))->suffix(__('(as on your ID)'));
```

| Option / method | |
|---|---|
| `text` | the text; a Closure gets the element and its group row |
| `prefix`, `suffix` | texts before and after it (`span.nata-label-prefix`, `span.nata-label-suffix`, normal weight next to a bold label, and the suffix at opacity 0.75, `--nata-label-muted`: `nata.form.css`), escaped unless `allowHtml`; e.g. `'suffix' => __('(optional)')` |
| `required` | the required cue: `true`, `false`, or `null` (as the element: `required`, `showRequired`) |
| `cue` | the required cue (`*`); `requiredLabelCue` on the element is the same |
| `optional` | the cue of a field that is not required: a text, `false`, or `null` (the theme's `optionalCue`) |
| `hidden` | for screen readers only (`nata-sr-only`) |
| `tooltip` | a text, a Closure (tooltip, element, row) or a Tooltip; `tooltip` on the element is the same |
| (dot notation) | any key of an element's configuration can be dotted (`'attrs.class'`, `'label.suffix'`); a `label` given as a text, `false` or a Closure next to `label.*` keys is the text, in any order; a `label.*` key wins over the same key of a `label` array |
| `id`, `class` | the id of the label's tag (a group's `aria-labelledby` follows it), classes added to the theme's `label` |

"(optional)" on every field that is not required, per theme:
`'optionalCue' => true` (translated `__('(optional)')`) or a text; not on a
lone checkbox or switch, where "no" is an answer; theme class key
`optional`. The render's `label` (a text, `false`, `'placeholder'`) changes
only the text.

### Parse, validate, format

A submitted value goes UI → model, and a model value model → UI:

```
submitted ─ _parseValue() ─ parse ─ validation ─ model
model ─ _formatValue() ─ format ─ control
```

```php
$this->add([
    'name' => 'price',
    'element' => 'number',
    'decimals' => 2,
    'parse' => fn($euros) => is_float($euros) || is_int($euros) ? (int)round($euros * 100) : $euros,
    'format' => fn($cents) => number_format($cents / 100, 2, ',', '.'),
]);
```

- `parse` runs before the validation, which checks what it returns, and not
  on an empty value. A value it cannot convert is returned as is, for the
  validation to refuse.
- `format` runs on the value of the model or the default, and on a submitted
  value that is valid. A refused value is shown again as typed.
- `_parseValue()` and `_formatValue()` are the element type's own (Number
  reads the locale's separators, Url adds http://, Date reads a localized
  date and shows its `dateFormat`); the callbacks run after them.

An element type validates in `_validate($value): ?string`: the error, or
null when valid. It checks the (parsed) value and changes nothing. The
required, array, length and match rules are the element's, around it.

PHP API:

```php
$element->render(array $options = []): string   // the whole field
$element->control(array $options = []): string  // the control only
$element->fieldData(array $options = []): array  // $field, for a custom renderer
```

## 5. Widgets

The widget comes from the element: `'widget'` when given, else the one named
like the element type when it exists (`select`, `textarea`…), else the one of
its family (every type built on text or number is `input`, on select
`select`…). Identifiers that are not numbers are not `type="number"`:
`fiscalId` is `type="text" inputmode="numeric"` (no spinner, leading zeros
kept), `postal` is `type="text"` (a postal code can have a hyphen, which a
numeric keyboard lacks) and `phone` is `type="tel"`.

Core widgets (`Nata\Form\Widget\*`):

`input` (every text-like type), `textarea`, `select` (optgroups, multiple),
`checkboxes`, `radios`, `toggle`, `hidden`, `static`, `color` (text input for
the colour picker), `phone` (prefix select +
input), `password` (show-password button), `upload`, `editor`,
`autocomplete`, `location`, `rating`, `button`.

Translatable elements (`translate`) render one control per language in a
`form-lang-container`, each with every attribute of the element (`required`,
`aria-*`, `data-show-when`…).

A custom control, two ways:

- **Smarty**: `templates/Form/<theme>/widget/<name>.tpl`, used by
  `'widget' => '<name>'`. It gets `$element`, `$field`, `$options` (the
  element's `widgetOptions` merged with the render's `widget_options`) and
  `$attrs` (the control's attributes, theme classes and aria included, as an
  HTML string). A theme widget whose control is not a form control (a `<div>`)
  says so in the theme config, `'labelable' => ['upload' => false]`, and gets
  a `span` label with `aria-labelledby` on `$attrs`:

  ```smarty
  {* widget/textarea_counter.tpl *}
  <textarea {$attrs} data-char-counter="{$field.id}-count">{$element->getValueOutput()}</textarea>
  <p id="{$field.id}-count" class="field-description text-right">…</p>
  ```

  A theme's `widget/<name>.tpl` also replaces a core widget of the same name
  in that theme.

- **PHP**: a class extending `Nata\Form\Widget\Widget`, registered with
  `Configure::write('Form.widgets.<name>', MyWidget::class)`. It implements
  `render(Element $element, array $attrs, array $options, Theme $theme): string`
  and, for a non-form control, `labelable(): bool` returning false.

## 6. Upgrading an app from 2.x

1. `composer require nataphp/core:^3.0`.
2. Move the theme out of the form classes: `$this->theme('x')` /
   `'theme' => 'x'` → `Configure::write('Form.theme', 'x')`.
3. Theme templates: `default.tpl` → `field.tpl` (contract in 2);
   `element/*.tpl` that only set classes or aria → delete them and put the
   classes in `Form.themes.<name>.classes`; real custom controls →
   `widget/<name>.tpl`; templates that replace label and control together →
   `<layout>.tpl`.
4. Elements: `'template' => 'x'` → `'widget' => 'x'` or `'layout' => 'x'`;
   `'labelAsPlaceholder' => true` → render option `label='placeholder'`;
   `'columnSize'` → remove; `'format' => 'd/m/Y'` of a date → `'dateFormat'`.
   An element class of the app: `_valid($data): bool` → `_validate($value):
   ?string`, with conversions in `_parseValue()` / `_formatValue()`.
5. Templates: `{Form->render field='x' add_class='…'}` → `{Form->field name='x'}`
   and the repeated classes into the theme's class map; `{Form->render}` (the
   rest of the fields) → `{Form->fields}`.
6. Remove contours of NATAPHP-19 and NATAPHP-26 (classes of `open`, CSRF
   field per form).

## 7. Bot protection

A public form can be protected from spam bots without a CAPTCHA, a
third-party script, a cookie or a session. It is off by default and turned on
form by form: `botProtection` `true` or an array of options. How to use it, every option and the things to
know are in [Bot protection](../../docs/form/bot-protection.md); this is how
it is built.

| Part | Job |
|---|---|
| `Form::botProtection()` | the options in force for this request (the form's, merged over Configure `Form.botProtection`, which holds defaults and turns no form on), or `false` |
| `Form::botTrap()` | the markup: trap field, signed time, and with `replay` or `pow` the signed id (`_bp`) and `nata.pow.min.js`. Printed once per form shown, by `{Form->close}`, `{Form->all}` or `render()` |
| `Nata\Form\Honeypot` | the trap field and the signed time (HMAC of `Security.salt`); its name is drawn per form shown from `names`, signed in the token, and never one the form posts (`exclude`) |
| `Nata\Form\ProofOfWork` | the signed challenge `salt.bits.hmac`: its salt is the id that `replay` spends, and with bits the browser adds a nonce whose SHA-256 starts with that many zero bits |
| `Nata\Cache\RateLimiter` | `rateLimit`: valid submissions per IP and form |
| `nata.pow.min.js` (`frontend/src/js/form/pow.js`, also in `nata.form.min.js`) | does the work in a Web Worker and holds a submission until it is done and `minSeconds` have passed |

On submit, `isTrapped()` checks the trap and the time, then the challenge,
then whether its id was spent, then the rate limit, and remembers the first
reason (`trapReason()`). `isValid()` asks it first: a caught submission is
not valid, without an error and without validating any field, so the
controller answers it with a fake success. When `isValid()` is true, the
submission's id is written to the cache (`form_bp_<salt>`) and it counts for
the rate limit: only valid submissions are spent, so a person who fixes an
error and sends again is not caught.

The trap and the token are top-level request keys, outside the form's name,
read from the raw request data (`_rawData()`).
