# Select (`'element' => 'select'`)

Class `Nata\Form\Element\Select`, extends `Nata\Form\Element` (see
[Elements](../elements.md)). A drop-down list: one value, or several with
`'multiple' => true`. It posts the `value` of the chosen `<option>` (a string),
or a list of them; the model gets that string, or an array of strings with the
empty ones removed. Only values that are options of the element are accepted.

This page also explains, once for every element with options (select, chosen,
checkbox, radio, country, yesno, gender…), [how options are given](#giving-the-options).

> **Read this first: keys are labels by default.** In the core,
> `OptionRegistry::valueAsKey()` is `false`, so `['draft' => 'Draft']` gives
> `<option value="Draft">draft</option>` and `[1 => 'Featured']` gives
> `value="Featured"` with the text `1`. Most apps turn it on once in
> `config/bootstrap.inc.php` with `OptionRegistry::valueAsKey(true)`; then the
> key is the value and the text the label. **Every example in the element pages
> assumes `valueAsKey(true)`.** Without it, put `'@valueAsKey' => true` as the
> first key of the options array (it covers option groups too):
> `'options' => ['@valueAsKey' => true, 'draft' => __('Draft')]`.
> Details in [Keys and values](#keys-and-values-optionregistryvalueaskey).

## Example

```php
namespace App\Form;

use Nata\Form\Form;
use Nata\ORM\TableRegistry;

class Post extends Form {

    public function initialize() {
        $this->add([
            'name' => 'status',
            'element' => 'select',
            'label' => __('Status'),
            'required' => true,
            'placeholder' => __('Choose a status'),
            'options' => [
                'draft' => __('Draft'),
                'published' => __('Published'),
            ],
        ]);

        $this->add([
            'name' => 'category_ids',
            'element' => 'select',
            'label' => __('Categories'),
            'multiple' => true,
            'options' => TableRegistry::get('Categories')->find('list')->toArray(),
        ]);
    }

}
```

```smarty
{Form->field name='status'}
{Form->field name='category_ids' attrs=['size' => 8]}
{Form->field name='status' label='placeholder'}   {* the label as the empty first option *}
{Form->control name='status'}                      {* the <select> alone *}
```

## Options

Common options (label, required, attrs, value, `onlyOptions`…) are in
[Elements](../elements.md#common-options). Select's own:

| Option | Type | Default | Effect |
|---|---|---|---|
| `options` | array | none | The choices. See [Giving the options](#giving-the-options). |
| `multiple` | bool | `false` | Several values: `multiple` on the `<select>`, the name gets `[]`, an empty hidden input before it, the value is an array. |
| `placeholder` | string | none | A first option with that text and the value `' '` (a space), selected while the field has no value. Single selects only; not added when the options already have a `''` option. |
| `noOptionsMessage` | string | `__('No options')` | Shown, in a `<p>` with the theme class `empty`, instead of the `<select>` when there are no options. |
| `enableChosen` | bool | `false` | Adds the class `form-select-chosen` and `data-placeholder` (from `placeholder`) for the jQuery Chosen plugin. The same as [`'element' => 'chosen'`](chosen.md). |

Each option is a getter/setter too: `$element->multiple(true)`,
`->placeholder(__('Pick one'))`, `->noOptionsMessage(…)`, `->enableChosen(true)`.

### Giving the options

`'options'` is read when the options are first needed (validation or
rendering), into an `OptionRegistry` (`$element->options()`). The same rules
apply to every element with options.

#### Keys and values: `OptionRegistry::valueAsKey()`

How a `key => text` pair is read depends on a global switch:

```php
// config/bootstrap.inc.php
use Nata\Form\OptionRegistry;

OptionRegistry::valueAsKey(true);
```

| Shape | `valueAsKey(true)` (what apps set) | `valueAsKey(false)` (the core default) |
|---|---|---|
| `['draft' => 'Draft']` | value `draft`, text `Draft` | value `Draft`, text `draft` |
| `['Draft' => 'draft']` | value `Draft`, text `draft` | value `draft`, text `Draft` |
| `['red', 'green']` (a plain list) | values `0`, `1` | texts `0`, `1` |

The examples in these pages assume `valueAsKey(true)`: **the key is the value,
the text is the label**. One element can read its array either way with an
`'@valueAsKey'` entry, which must be the **first** key (it applies to the
entries after it, groups included, and the global setting is restored after
the array):

```php
// key = value, whatever the global setting
'options' => ['@valueAsKey' => true, 'draft' => __('Draft'), 'published' => __('Published')],

// text => value, whatever the global setting
'options' => ['@valueAsKey' => false, __('Yes') => 1, __('No') => 0],
```

Option arrays with `label` and `value` keys, and Enum items, read the same in
both modes.

A plain list of texts posts its indexes (`0`, `1`…); for "value = text" use
`array_combine($list, $list)`.

#### Every way to write an option

```php
'options' => [
    // value => text
    'draft' => __('Draft'),

    // an array with 'label' AND 'value' (the key is then ignored)
    'archived' => [
        'label' => __('Archived'),
        'value' => 'archived',
        'disabled' => true,                       // not selectable
        'description' => __('Hidden from the site'),
        'attrs' => ['data' => ['color' => 'grey'], 'class' => 'text-gray-500'],
    ],
],
```

| Key of an option array | Effect |
|---|---|
| `label` | the text (escaped) |
| `value` | the value posted; `true`/`false` become `1`/`0` |
| `disabled` | the option cannot be chosen (`disabled`); defaults to the element's `disabled` |
| `selected` / `checked` | always selected, whatever the value (normally you leave it out: the element's value selects) |
| `description` | select: the `title` of the `<option>`; checkbox and radio: a help line under the text |
| `icon` | checkbox and radio only: an image before the text (a storage file goes through the `Image` helper at 128x128, else the URL as given) |
| `attrs` | attributes of the `<option>`/`<input>`; `'data' => [...]` gives `data-*`, `class` is added |
| `prepend` | `true`: put this option first, before options loaded earlier |

An option array needs **both** `label` and `value`: `'pt' => ['label' => 'Portugal']`
is dropped with a PHP warning (the key is not used as the value). An array
without `label` is read as `[text => value]`: `[['Portugal' => 'pt']]`.

A list of option arrays works the same:

```php
'options' => [
    ['label' => __('Small'), 'value' => 's'],
    ['label' => __('Large'), 'value' => 'l', 'attrs' => ['data' => ['price' => 3]]],
],
```

#### Option groups (`<optgroup>`)

A string key whose value is an array without `label`, `value` or `prepend` is a
group; its entries follow the same `valueAsKey` rule:

```php
'options' => [
    __('Portugal') => ['lis' => 'Lisboa', 'opo' => 'Porto'],
    __('Spain') => ['mad' => 'Madrid'],
],
```

```html
<select id="f-city" name="f[city]" class="…" aria-describedby="f-city-error"><optgroup label="Portugal"><option value="lis">Lisboa</option><option value="opo">Porto</option></optgroup><optgroup label="Spain"><option value="mad">Madrid</option></optgroup></select>
```

Groups are for selects only: a checkbox or radio with groups fails
(`Call to undefined method OptionGroup::id()`).

#### From a table, an enum, or code

```php
use Nata\ORM\TableRegistry;

// primary key => display field
'options' => TableRegistry::get('Users')->find('list')->toArray(),

// other columns, or grouped (each group an <optgroup>)
'options' => TableRegistry::get('Cities')->find('list', [
    'keyField' => 'id', 'valueField' => 'name', 'groupField' => 'country_name',
])->toArray(),

// an Enum behaviour list (EnumItem objects carry their value and text)
'options' => TableRegistry::get('Posts')->enum('status')->get(),
'options' => TableRegistry::get('Posts')->enum('status')->except(['deleted'])->get(),
```

Pass an **array**: an `EnumSet` itself (without `->get()`), a query or a
Closure is not read as options. Options that depend on the record or the user
are built in `initialize()` (where `$this->data()` and your own properties are
available), or loaded later on the element:

```php
$owner = $this->add(['name' => 'owner_id', 'element' => 'select', 'label' => __('Owner')]);
$owner->options()->loadAll($this->_ownersOf($this->data('team_id')));
$owner->options()->load(['label' => __('Me'), 'value' => $this->_userId, 'prepend' => true]);
```

`OptionRegistry` methods: `load($value, $config)` / `loadAll(array)` /
`loadGroup($label, array)`, `get($value = null)`, `has($value)`, `count()`,
`isEmpty()`, `unload($value)`, `clear()`, `select($value)`, `disable($value)`
(these two compare the key strictly: an integer for a numeric value, and only
outside groups).

#### The `''` option and the placeholder

- `'' => __('Nobody')` is a real "none" option: it is rendered with
  `value=""`, selected while the field is empty, and it replaces the
  `placeholder` option. Use it when "none" is an answer.
- `'placeholder' => __('Choose…')` (element) adds a first option with the value
  `' '`; a posted `' '` counts as empty, so `required` still refuses it.
- The render option `placeholder='…'` or `label='placeholder'` adds a first
  option with `value=""` instead (no element change).
- A multiple select gets neither.

## Validation

- `required`: an empty value (`''`, `' '`, nothing chosen) gives
  `This field is required!`. `'0'` is a value, not empty.
- **The value must be an option** (each value, for a multiple select):
  otherwise `Choose one of the options.` Values in groups count. Turn it off
  with `'onlyOptions' => false` (options added in the browser), see
  [common options](../elements.md#common-options). Elements without options
  at validation time are not checked.
- An array posted to a single select: `Invalid value.`
- Constraint attributes: `required` on the `<select>`.

## Value

| | Posted | Model gets |
|---|---|---|
| single | `f[status]=draft` | `'draft'` (a string; `valueType` casts it) |
| single, nothing chosen | `''` or `' '` | `''` (or nothing, on a record that had no value) |
| multiple | `f[tags][]=` (hidden) + `f[tags][]=a` … | `['a', …]`: trimmed, empty values removed, reindexed |
| multiple, nothing chosen | `f[tags][]=` | `[]` |
| `readOnly` | the hidden copy | nothing: the model keeps its value |

The model value selects the option(s) when the form is shown; a value that is
no option selects nothing. `(string)$element` gives the text of the selected
option(s), joined by `, ` (see the tips: it fails on an empty value).

## Rendering

Widget `select` (theme class `select`). Real output, theme `nata`:

```html
<!-- required, element placeholder -->
<div class="form-group f-status w-full mb-5"><div class="nata-field-head mb-1.5"><label for="f-status" class="block text-sm font-medium text-gray-700">Status<span class="text-red-500 ml-0.5" aria-hidden="true">*</span></label></div><select id="f-status" name="f[status]" class="…" required aria-describedby="f-status-error"><option value=" ">Choose…</option><option value="draft">Draft</option><option value="published">Published</option><option value="archived" title="Old" disabled>Archived</option></select><div id="f-status-error" class="nata-field-error"><span data-nata-form-error-message></span></div></div>

<!-- a '' option -->
<select id="f-owner" name="f[owner]" class="…" aria-describedby="f-owner-error"><option value="" selected>Nobody</option><option value="1">Ana</option><option value="2">Rui</option></select>

<!-- multiple: an empty hidden input first; the hidden optgroup stops iOS showing the first option as chosen -->
<input name="f[tags][]" type="hidden"><select id="f-tags" name="f[tags][]" class="…" multiple aria-describedby="f-tags-error"><optgroup disabled hidden></optgroup><option value="a" selected>A</option><option value="b">B</option></select>

<!-- readOnly: disabled select (id gets -readonly) and a hidden input with the value -->
<select id="f-ro-readonly" name="f[ro]" class="…" disabled aria-describedby="f-ro-readonly-error"><option value="1">One</option><option value="2" selected>Two</option></select><input name="f[ro]" type="hidden" value="2">

<!-- no options -->
<p id="f-empty" class="text-sm text-gray-500 italic">No options</p>

<!-- {Form->field name='rph' label='placeholder'}: no visible label, aria-label instead -->
<select id="f-rph" name="f[rph]" class="…" aria-label="Status" aria-describedby="f-rph-error"><option value="">Status</option><option value="a">A</option><option value="b">B</option></select>
```

Option `attrs` reach the `<option>`: `<option value="s" class="x" data-price="3">Small</option>`.

Theme `daisyui`: `class="select select-bordered w-full"`. Classes are the
theme's `select` key; `empty` styles the "no options" message.

## Client side

No script of its own. A multiple select can be enhanced by Chosen (see
[chosen](chosen.md)); `showWhen`/`hideWhen` and live validation work on a
select like on any field ([JavaScript](../javascript.md)). Each option's
`attrs.data` are on the `<option>` for your own scripts
(`select.selectedOptions[0].dataset.price`).

## Tips

- **Values `0` and `''`**: `0` is a valid answer, also for `required`. To offer
  "none", use a `''` option, not `0`.
- **Required + placeholder in the browser**: the element placeholder's value is
  a space, which the browser does not take as "no value" (no `:user-invalid`
  styling). The server still refuses it. For browser-side cues use the render
  option `placeholder=` / `label='placeholder'` (value `""`).
- **Changing options in JavaScript** (dependent selects): the server refuses
  values it did not offer; set `'onlyOptions' => false` and check the value
  yourself, or build the options on the server from the submitted parent.
- **Option arrays need `value`**: `'pt' => ['label' => 'Portugal']` disappears.
- **`'@valueAsKey'` goes first** in the array, or the entries before it are read
  with the global rule.
- **`(string)$element`** throws a `TypeError` when the value is empty or `'0'`
  (`__toString()` returns nothing); read `$element->value()` and
  `$element->options()->get($value)?->label()` instead.
- Long lists of countries or languages: see [country](country.md) and
  [language](language.md) (both have known issues, read them first).
- A searchable select of many records: [autocomplete](autocomplete.md) with a
  `url`, instead of thousands of `<option>`s.
