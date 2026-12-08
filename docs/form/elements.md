# Elements

What every form element has in common: how it is declared, the options
that every type accepts, the methods you call on it from a form or a
controller, and how it validates. At the end, the [index of the element
types](#element-types), each with its own page.

The architecture behind this (widgets, themes, the `field.tpl` contract) is
in [src/Form/README.md](../../src/Form/README.md); this page links to it
instead of repeating it.

## Declaring an element

Elements are added in the form class's `initialize()`:

```php
namespace App\Form\Users;

use Nata\Form\Form;

class Signup extends Form {

    public function initialize() {
        // One array with the name inside
        $this->add([
            'name' => 'email',
            'element' => 'email',
            'label' => __('Email'),
            'required' => true,
            'attrs.autocomplete' => 'email',
        ]);

        // The name, then the configuration
        $this->addElement('nickname', [
            'element' => 'text',
            'label' => __('Nickname'),
            'maxLength' => 20,
        ]);

        // Several at once
        $this->elements()->loadAll([
            ['name' => 'birthday', 'element' => 'date', 'label' => __('Birthday')],
            ['name' => 'newsletter', 'element' => 'yesno', 'label' => __('Newsletter')],
        ]);
    }

}
```

`add()` returns the element. `addElement()` and `elements()->load()` take the
name first and the configuration second.

> **Not `add('name', [...])`.** `Form::add()` with a name **and** a second
> array adds a *group of rows* named that way, with the array as its
> elements. For one element, use `add([... 'name' => …])`, `addElement()` or
> `elements()->load()`. Groups are in [Building forms](form.md).

### `element`, `type` and `className`

- `'element' => '<key>'` picks the type. The key is the class name of
  `Nata\Form\Element\*` in lower camel case: `text`, `fiscalId`,
  `staticText`, `datetimelocal`. It goes through `Inflector::camelize()`,
  so the snake case spelling (`fiscal_id`) finds the same class. Write the
  key as in the [index](#element-types): on a case-sensitive file system
  `fiscalid` or `datetimeLocal` find no class.
- An app's element class is found first: `'element' => 'vat'` loads
  `App\Form\Element\Vat` when it exists, else `Nata\Form\Element\Vat`.
- `'className' => \App\Form\Element\Vat::class` names the class directly.
  Give `'element'` too: the element type is what picks the widget and the
  HTML `type` (see [surprises](#things-to-know)).
- `'type'` is the 2.x name of `'element'`, still read. When both are given,
  `type` wins. In `Form::add()`, a `'type'` of `button`, `submit` or `link`
  adds a button, not an element.

### The name

`name` is the field's key in the model and in the request. A dotted name is
a nested value:

| `name` | HTML `name` | `id` |
|---|---|---|
| `email` | `users[email]` | `users-email` |
| `address.city` | `users[address][city]` | `users-address-city` |

`users` is the form's name. With the form option `'flattenData' => true` the
HTML name is the element's name alone. To change the control's id, use
`'attrs' => ['id' => …]` (the label's `for` and the `aria-*` ids follow it).

### Dot notation

Any key of the configuration can be dotted; the configuration goes through
`Hash::expand()` before the element is built:

```php
$this->addElement('website', [
    'element' => 'url',
    'label' => __('Website'),
    'label.suffix' => __('(optional)'),
    'attrs.class' => 'font-mono',
    'attrs.data.track' => 'website',     // data-track="website"
]);
```

A `label` given as a text (or `false`, or a Closure) next to `label.*` keys
is the label's text; see [Label](../../src/Form/README.md#label).

## Common options

These are the options of `Nata\Form\Element`, so every type takes them.
Options of one family (addons of an input, `min`/`max` of a number, the
`options` of a select…) are in the next section and on each type's page.

### Label and help

| Option | Type | Default | What it does |
|---|---|---|---|
| `label` | string, `false`, Closure, array, `Label` | none | The label. A Closure `fn ($element, $row)` gives the text when it is read. An array sets the `Label` options: `text`, `prefix`, `suffix`, `required`, `cue`, `optional`, `hidden`, `tooltip`, `id`, `class`. `false`: no label. Details: [Label](../../src/Form/README.md#label). |
| `description` | string, `false` | `null` | Help text under the control (`<id>-description`, in the control's `aria-describedby`). Escaped unless `allowHtml`. Without a description, text fields get an automatic sentence for their length rules (see [What the browser gets](#what-the-browser-gets)). |
| `tooltip` | string, Closure, `Tooltip` | none | An info button next to the label with this text; the same as `label.tooltip`. A Closure gets `($tooltip, $element, $row)`. |
| `requiredLabelCue` | string | `'*'` | The required cue; the same as `label.cue`. |
| `showRequired` | bool, callable | `null` | Shows the required cue without the `required` rule (a file needed only on a new record). A callable gets `($element, $row)`. |
| `allowHtml` | bool | `false` | The label text, its prefix and suffix and the description are printed as HTML instead of escaped. |

`placeholder` is not an option of every element: the text-like types
(`Input` and its children) and `select` take it, and every field takes the
render option `placeholder` ([render options](../../src/Form/README.md#render-options)).

### Control and rendering

| Option | Type | Default | What it does |
|---|---|---|---|
| `attrs` | array | `[]` | HTML attributes of the control. `data` is an array of `data-*` attributes. `class` is added after the theme's classes. Semantic attributes belong here (`autocomplete`, `inputmode`, `rows`); design classes belong to the theme. |
| `widget` | string | from the type | The control to draw: `toggle`, `segmented`, a core widget, an app widget or a theme's `widget/<name>.tpl`. See [Widgets](../../src/Form/README.md#5-widgets). |
| `widgetOptions` | array | `[]` | Values for the widget that are not HTML attributes (a button text, an icon). The render option `widget_options` is merged over them. |
| `layout` | string, `false` | the form's | The field template of the theme by default: `field`, `horizontal`, any `<layout>.tpl`. `false`: the control alone. The render option `layout` wins. |
| `row` | string, int | one row per element | Elements with the same `row` are rendered side by side through the theme's `row.tpl`. See [Rows](#rows). |
| `render` | bool | `true` | `false`: the element is never rendered (it still validates and takes its value). |
| `disabled` | bool | the form's `disable` | Renders `disabled`. A disabled element is not validated and its posted value is ignored. |
| `readOnly` | bool | `false` | Renders `readonly`. Same as `disabled` for the value: never validated, the posted value is ignored. |
| `showWhen` | array | `null` | Shows the field only when other fields have some values. See [Conditional display](#conditional-display). |
| `hideWhen` | array | `null` | The opposite: hides the field when other fields have those values. |
| `liveValidate` | bool | `null` (the form's) | `true`: this field is checked with the server when it changes; `false`: never, even when the form has `liveValidate`. See [Live validation](../../src/Form/README.md#live-validation-of-a-field). |

### Value

| Option | Type | Default | What it does |
|---|---|---|---|
| `value` | mixed | `null` | The default value, shown when the model has none. On a valid submission, when nothing was posted and the model is empty, the model gets it; a `disabled` or `readOnly` element gives it to an empty model too. |
| `valueType` | string | `null` | Casts the value with `settype()`: `'integer'`, `'float'`, `'boolean'`, `'string'`. With `'integer'`, an empty string is `null`. |
| `parse` | callable | `null` | `fn ($value, $element)`: the submitted value to the model's, before the validation. Not called for an empty value. |
| `format` | callable | `null` | `fn ($value, $element)`: the model's value to the control's. Not called for `null`. A string is refused (a date's format is `dateFormat`). |
| `translate` | bool | from the model | One value per language: one control per language, posted as `name[pt]`, `name[en]`. `null` asks the model whether the field is translatable. For the text-like types and `textarea`. |
| `languages` | array | `I18n::available()` | The languages of a translated element. |
| `options` | array | `null` | The choices of `select`, `radio`, `checkbox` and their children; the format is on their pages ([select](elements/select.md)). |

Parse and format, with an example, are in [Parse, validate,
format](../../src/Form/README.md#parse-validate-format).

### Validation

| Option | Type | Default | What it does |
|---|---|---|---|
| `required` | bool, string, Closure | `false` | `true`: required, with the message "This field is required!". A string: required, with that message. A Closure `fn ($element, $row)` returns either. |
| `minLength` | int | `null` | Minimum length in characters (`mb_strlen`). |
| `maxLength` | int | `null` | Maximum length in characters. |
| `length` | int | `null` | Exact length in characters. |
| `between` | `[min, max]` | `null` | Length between `min` and `max` characters (not a numeric range: that is `min`/`max` of [number](elements/number.md)). |
| `match` | string | `null` | A regular expression the value must match (`'/^[A-Z]{2}\d{4}$/'`), or a literal string the value must be equal to. |
| `validation` | callable | `null` | `fn ($element, $row)`: a rule of your own. See [Custom validation](#custom-validation). |
| `empty` | Closure | `null` | `fn ($value, $element, $row): bool`: what counts as empty for this element (and so for `required`). |
| `onlyOptions` | bool | `true` | Choice types: a value that is not one of the options is an error ("Choose one of the options."). `false` for options added in the browser. |

The length and match rules apply to text; on a translated element they
apply to each language's value.

### Compatibility names

Read for 2.x configurations; prefer the names on the right.

| Old | Now |
|---|---|
| `'type' => 'text'` | `'element' => 'text'` |
| `'valid' => $callable` | `'validation' => $callable` |
| `'rules' => ['required' => true, 'maxLength' => 50]` | the same keys at the top level (merged in) |
| `'config' => [...]` | the same keys at the top level (merged in) |

Removed in 3.0, and an exception names the replacement: `theme`,
`template`, `columnSize`, `labelAsPlaceholder`
([what changes from 2.x](../../src/Form/README.md#1-what-changes-from-2x)).

## Options of the families

Taken by a type and its children; each type's page has the full list.

| Family | Options |
|---|---|
| `Input` (text-like types, see the index) | `placeholder`, `prepend`, `append`, `prependButton`, `appendButton`, `clearUrl`, `multiple` |
| `Number` (`number`, `decimal`, `fiscalId`) | `min`, `max`, `step`, `decimals`, `decimalPoint`, `thousandsSeparator`, `removeTrailingZeros`, `mask`, `spinner` |
| `BaseTime` (`date`, `datetime`, `datetimelocal`, `time`) | `dateFormat`, `timezone`, `min`, `max`, `minDate`, `maxDate`, `minTime`, `maxTime`, `disabledPast`, `disabledFuture`, `datePicker`, `step` |
| `Select` | `options`, `placeholder`, `multiple`, `noOptionsMessage`, `enableChosen` |
| `Checkbox` | `options`, `inline`, `multiple` |
| `Radio` | `options`, `inline` |
| `Textarea` | `rows`, `allowUrls`, `prepend`, `append`, `prependButton`, `appendButton` |

## Element methods

Most configuration options have a method of the same name: called without
an argument it reads, with one it sets and returns the element. From a form
or a controller:

```php
$email = $form->elements()->get('email');
$city = $form->fieldsets()->get('address')->elements()->get('city');
```

### Value and state

| Method | Returns |
|---|---|
| `value()` | The value shown in the control: after a submission, the parsed and formatted value when valid, or the value as typed when not; else the model's value, else the default (`value` option), both formatted. |
| `data()` | The `ElementValue`: `data()->model()` the model's value, `data()->request()` the submitted one (parsed, after the validation). `data($value)` sets the submitted value. |
| `defaultValue()` | The `value` option. |
| `getValueOutput()` | `value()` escaped for HTML. |
| `isEmpty($value = null)` | Whether the value (or the given one) is empty: `''`, a blank string, `null`, an array of empty values. `'0'` and `false` are not empty. |
| `isValid()` | Validates once and keeps the answer; always `true` for a disabled or read-only element. |
| `error()`, `error($message)` | The error message, or sets it (and the element is no longer valid). |
| `hasError()` | Whether there is an error. |
| `isRequired()` / `required()` | Whether the element is required now / the rule (`required()` returns the message when it is). |
| `toArray()` | What the AJAX answer says of the element: `isValid`, `isEmpty`, `vartype`, `error`, `value`, `required`, `id`. |

### Configuration

| Method | |
|---|---|
| `name()`, `element()` | The name and the type key. |
| `id()` | The id as parts (`['users', 'email']`); `attrs()->id()` is the string (`users-email`). |
| `label()` | The `Label`, never `null`: `$element->label()->text(__('Name'))->suffix(__('(as on your ID)'))`; `(string)$element->label()` is its text. |
| `description()`, `tooltip()` | |
| `attributes()` / `attrs()` | The `Attributes`: `set()`, `get()`, `remove()`, `has()`, `addClass()`, `data()`, `addData()`. |
| `widget()`, `widgetOptions()`, `layout()` | |
| `disabled()`, `readOnly()`, `liveValidate()`, `showRequired()`, `translate()`, `languages()` | |
| `minLength()`, `maxLength()`, `length()`, `between()`, `match()`, `onlyOptions()`, `validation()`, `parse()`, `format()`, `valueType()` | |
| `options()` | The `OptionRegistry` of a choice type. |
| `config('key')` | Any option as given, including those of a type (`$element->config('dateFormat')`). |
| `form()`, `groupRow()` | The form, and the group row the element is in (or `null`). |

### Rendering from PHP

```php
$element->render(['class' => 'input-lg']);   // the whole field
$element->control();                          // the control only
$element->fieldData();                        // the $field array of field.tpl
```

They take the [render options](../../src/Form/README.md#render-options) and
never change the element. In templates use `{Form->field}` and
`{Form->control}` ([the template helper](helper.md)).

## Validation

`$form->isValid()` validates every element. For each one:

1. A `disabled` or `readOnly` element is valid; its posted value is ignored.
2. The submitted value goes through the type's `_parseValue()` and the
   `parse` callback (not when empty).
3. The `validation` callback runs (see below).
4. Empty value: an error if `required`, else valid; nothing else is checked.
5. An array posted to a type of one value (`name[]=x` on a text field):
   "Invalid value.".
6. The type's own check (an email, a date, one of the options…).
7. `length`, `minLength`, `maxLength`, `between`, `match`, in that order;
   the first that fails sets the error.

The messages name the field by its label's text:

| Rule | Message |
|---|---|
| `required` | "This field is required!", or the text given |
| `length` | "Must have 8 characters." |
| `minLength` | "Nickname has 2 characters. Must have at least 3 characters." |
| `maxLength` | "Nickname has 25 characters. Must have at most 20 characters." |
| `between` | "Nickname must have between 3 and 20 characters. At the moment has 25." |
| `match` | "The value doesn't match." |

A valid value goes to the model; an invalid one is shown again in the
control, next to its error (see [things to know](#things-to-know) for
`maxLength`).

### Custom validation

The `validation` callback gets the element and its group row (`null`
outside a group). It runs before the other rules, and what it returns
decides what happens next:

| The callback | Result |
|---|---|
| returns `true` or `false` | That is the answer: **no other rule runs**, not even `required`. Set `$element->error()` before returning `false`, or the field is invalid with no message. |
| sets `$element->error()` and returns nothing | Invalid, with that error. |
| returns nothing, sets no error | The other rules run as usual. |

So a check that adds to the usual rules returns nothing:

```php
$this->addElement('username', [
    'element' => 'text',
    'label' => __('Username'),
    'required' => true,
    'maxLength' => 30,
    'validation' => function ($element, $row) {
        $value = $element->value();
        if (!$element->isEmpty($value) && $this->_usernameTaken($value)) {
            $element->error(__('This username is taken.'));
        }
    },
]);
```

(`_usernameTaken()` stands for a method of your form class.) An empty value
still gets the `required` message and a long one the `maxLength` message.

For a rule on several fields, use the form's `afterValidation()`: set the
error and also `$event->data('valid', false)`, or the controller still sees
a valid form ([Rules across fields](form.md#rules-across-fields-aftervalidation)).

### Errors from outside

```php
// In the controller, after $form->isValid()
$form->invalidate('email', __('This email is already registered.'));

// Or on the element
$form->elements()->get('email')->error(__('This email is already registered.'));
```

Either, called in the controller after `isValid()`, makes the form invalid
and reaches the AJAX answer and the rendered field (inside
`afterValidation()` see above). `invalidate()` finds only the form's own elements (not those of a
fieldset or a group row: set their `error()` directly) and throws
`InvalidArgumentException` for an unknown name.

## What the browser gets

The rules become constraint attributes, so the browser, CSS
(`:user-invalid`) and screen readers know them; the server still checks
everything (`<form>` has `novalidate`). Details and the order of the
attributes: [Attributes](../../src/Form/README.md#attributes).

| Rule | Attribute |
|---|---|
| `required` | `required` (not on a disabled or read-only element, not on each box of a list of checkboxes) |
| `minLength`, `maxLength`, `length`, `between` | `minlength`, `maxlength` (text-like inputs only: `text`, `email`, `password`, `search`, `tel`, `url`) |
| `match` | `pattern`, when the regular expression reads the same in the browser |
| `min`, `max`, `step` | of the number, range, date and time types |
| an error | `aria-invalid="true"`, the message in `#<id>-error` |

Length rules also give a hint under the field: only a maximum shows a
counter (`4/8`), a minimum or an exact length a sentence ("Minimum of 3 and
maximum of 20 characters"). The theme decides (`counter`, `lengthHint`).

A required text field of 8 characters at most, with a pattern, posted with
a wrong value (`nata` theme; long class lists shortened to `class="…"`):

```php
$this->addElement('code', [
    'element' => 'text',
    'label' => __('Voucher code'),
    'required' => true,
    'maxLength' => 8,
    'match' => '/^[A-Z0-9]+$/',
    'description' => __('Letters and digits, as printed.'),
]);
```

```html
<div class="form-group f-code nata-field--invalid …">
  <div class="nata-field-head …">
    <label for="f-code" class="…">Voucher code<span class="…" aria-hidden="true">*</span></label>
  </div>
  <input id="f-code" name="f[code]" type="text" value="ab-1" class="…"
         required maxlength="8" pattern="[A-Z0-9]+"
         aria-describedby="f-code-description f-code-counter f-code-error" aria-invalid="true">
  <span id="f-code-counter" class="…" data-nata-counter-for="f-code" data-max="8" …>4/8</span>
  <p id="f-code-description" class="…">Letters and digits, as printed.</p>
  <div id="f-code-error" class="nata-field-error nata-field-error--visible …">
    <span data-nata-form-error-message>The value doesn't match.</span>
  </div>
</div>
```

The parts of the field and their classes come from the theme's `field.tpl`
([its contract](../../src/Form/README.md#fieldtpl-contract)).

## Conditional display

`showWhen` and `hideWhen` take a map of other fields' names and the value
(or a list of values) that triggers them:

```php
$this->addElement('kind', [
    'element' => 'select',
    'label' => __('You are'),
    'options' => ['@valueAsKey' => true, 'person' => __('A person'), 'company' => __('A company')],
]);
$this->addElement('company', [
    'element' => 'text',
    'label' => __('Company'),
    'showWhen' => ['kind' => 'company'],
    'required' => fn ($element) => $element->form()->elements()->get('kind')->value() === 'company',
]);
```

The control gets `data-show-when` (or `data-hide-when`) with the id of each
field it watches, and `nata.form.js` hides or shows the field's
`.form-group` when that field changes. A name of a fieldset's element works
too; in a group row, `this.<field>` is a field of the same row.

It is only display: the server validates a hidden field as any other. Make
a field that is required only when it is shown required by a Closure, as
above.

The watched field must be a control whose own `value` the script can read
(a select, an input). See [things to know](#things-to-know) for lists of
radios and checkboxes.

## Rows

Elements with the same `row` are rendered side by side by
`{Form->fields}` / `elements()->render()`, through the theme's `row.tpl`
(a grid of 2 to 6 columns in the core themes). Hidden fields are never part
of a row.

```php
$this->addElement('first_name', ['element' => 'text', 'label' => __('First name'), 'row' => 'name']);
$this->addElement('last_name', ['element' => 'text', 'label' => __('Last name'), 'row' => 'name']);
```

Use names, not numbers: elements without `row` are numbered 1, 2, 3… as
they are added, and an element with `'row' => 2` joins whatever has that
number.

## Things to know

Behaviour of the current code that is easy to trip on:

- **An unknown `element` key is not an error when the form is built.** The
  base `Nata\Form\Element` is loaded instead, and the render throws "Form
  widget "<key>" not found".
- **`className` without `element`** builds the class but the element has no
  type key: PHP warns (`Undefined array key "element"`), and a text-like
  class renders `type="text"` (an `Email` given only by `className` is not
  `type="email"`).
- **`'id'` in the configuration** replaces the form's id in the element's
  id *and* in the HTML `name` of text-like types (`custom[field]` instead
  of `users[field]`), so the browser posts the value where the form does not
  read it. Use `attrs.id`.
- **`maxLength` is also set from PHP when rendering**: `'attrs' =>
  ['maxlength' => false]` on the element does not remove it (the render
  option `attrs=['maxlength' => false]` does). And a value longer than
  `maxLength` is shown again cut to the maximum, not as typed.
- **`showWhen()` and `hideWhen()` as setters** are typed `?bool` and throw a
  `TypeError` with an array; set them in the configuration.
- **`showWhen` on radios or checkboxes**: the condition points at the id of
  the list (or, for a lone checkbox, at an id no control has), whose `value`
  the script cannot read, so the field never shows. A list of values
  (`['kind' => ['a', 'b']]`) is compared as given: write the values as
  strings.
- **`match` with a literal string** that the value is not equal to is
  passed to `preg_match()` as a pattern, which raises a PHP warning before
  the error.
- **`htmlTag` cannot be loaded**: `HtmlTag::render()` takes no argument
  while `Element::render(array $options = [])` does, so PHP stops with a
  fatal error ("Declaration … must be compatible") as soon as the class is
  loaded. Use `staticText`, or HTML in the template.
- **Options' keys are the labels in the core default**
  (`OptionRegistry::valueAsKey(false)`: `['Yes' => 1]`). Apps usually turn
  it on in `config/bootstrap.inc.php` with `OptionRegistry::valueAsKey(true)`
  (`[1 => 'Yes']`), and the element pages assume that. Examples that must
  work either way start the options with `'@valueAsKey' => true`. See
  [select](elements/select.md#keys-and-values-optionregistryvalueaskey).

## Element types

The `'element'` key, the class it loads (`Nata\Form\Element\<Class>`), its
parent and its purpose. The family decides the widget: every child of
`Input` is an `<input>` unless its page says otherwise.

| `'element'` | Class | Parent | Purpose |
|---|---|---|---|
| [`autocomplete`](elements/autocomplete.md) | `Autocomplete` | `Text` | Text input with suggestions (Flexdatalist); one value or a list. |
| [`baseTime`](elements/baseTime.md) | `BaseTime` | `Input` | Base class of the date and time types; not used on its own. |
| [`checkbox`](elements/checkbox.md) | `Checkbox` | `Element` | One checkbox, or a list of them (`multiple`). |
| [`chosen`](elements/chosen.md) | `Chosen` | `Select` | Select enhanced with Chosen.js. |
| [`color`](elements/color.md) | `Color` | `Input` | Colour picker; a hex colour (`#fff`, `#a1b2c3`). |
| [`country`](elements/country.md) | `Country` | `Select` | Select of countries. |
| [`date`](elements/date.md) | `Date` | `BaseTime` | A date, in the locale's format, with the date picker. |
| [`datetime`](elements/datetime.md) | `Datetime` | `BaseTime` | A date and time (`datetime-local`). |
| [`datetimelocal`](elements/datetimelocal.md) | `Datetimelocal` | `Datetime` | The same as `datetime`, under the HTML type's name. |
| [`decimal`](elements/decimal.md) | `Decimal` | `Number` | A number with decimals. |
| [`editor`](elements/editor.md) | `Editor` | `Textarea` | Rich text (Quill), with a configurable toolbar and images. |
| [`email`](elements/email.md) | `Email` | `Input` | An email address, or several (`multiple`). |
| [`fiscalId`](elements/fiscalId.md) | `FiscalId` | `Number` | A tax number, checked by country (`type="text" inputmode="numeric"`). |
| [`gender`](elements/gender.md) | `Gender` | `Select` | Select of genders. |
| [`hidden`](elements/hidden.md) | `Hidden` | `Input` | A hidden input; no label, no row. |
| [`htmlTag`](elements/htmlTag.md) | `HtmlTag` | `Element` | A piece of HTML among the fields; not usable in 3.0 (see [things to know](#things-to-know)). |
| [`input`](elements/input.md) | `Input` | `Element` | The base of every `<input>`; a plain text input on its own. |
| [`language`](elements/language.md) | `Language` | `Select` | Select of languages (the L10n catalogue), the user's selected. |
| [`location`](elements/location.md) | `Location` | `Input` | Latitude and longitude (`38.7223,-9.1393`), with a map. |
| [`month`](elements/month.md) | `Month` | `Input` | A month (`2026-12`). |
| [`name`](elements/name.md) | `Name` | `Text` | A person's name: letters, spaces, hyphens. |
| [`number`](elements/number.md) | `Number` | `Input` | An integer or decimal, in the locale's separators, with `min`, `max`, `step`. |
| [`password`](elements/password.md) | `Password` | `Input` | Password with a show button and strength rules. |
| [`phone`](elements/phone.md) | `Phone` | `Input` | Phone number (`type="tel"`), with a country prefix. |
| [`postal`](elements/postal.md) | `Postal` | `Input` | Postal code, checked by country. |
| [`radio`](elements/radio.md) | `Radio` | `Element` | One choice among options, as radios. |
| [`range`](elements/range.md) | `Range` | `Input` | A slider between `min` and `max`. |
| [`rating`](elements/rating.md) | `Rating` | `Input` | Stars, 0 to 5, halves allowed. |
| [`search`](elements/search.md) | `Search` | `Input` | Search input with its submit button. |
| [`select`](elements/select.md) | `Select` | `Element` | A `<select>`, single or `multiple`, with option groups. |
| [`staticText`](elements/staticText.md) | `StaticText` | `Element` | A value shown as text, not posted. |
| [`text`](elements/text.md) | `Text` | `Input` | A line of text; translatable. |
| [`textarea`](elements/textarea.md) | `Textarea` | `Element` | Several lines of text; translatable. |
| [`time`](elements/time.md) | `Time` | `BaseTime` | A time of day. |
| [`timezone`](elements/timezone.md) | `Timezone` | `Select` | Select of time zones. |
| [`upload`](elements/upload.md) | `Upload` | `Element` | File upload, one or several, with previews. |
| [`url`](elements/url.md) | `Url` | `Input` | A web address; `http://` added when missing. |
| [`week`](elements/week.md) | `Week` | `Input` | An ISO week (`2026-W49`). |
| [`year`](elements/year.md) | `Year` | `Select` | Select of years between `start` and `end`. |
| [`yesno`](elements/yesno.md) | `Yesno` | `Radio` | Yes or no, as two radios or a switch (`'widget' => 'toggle'`). |

An app adds its own type with a class in `App\Form\Element`, extending one
of these; its `_validate($value): ?string`, `_parseValue()` and
`_formatValue()` are described in [Parse, validate,
format](../../src/Form/README.md#parse-validate-format).
