# Chosen (`'element' => 'chosen'`)

Class `Nata\Form\Element\Chosen`, extends [`Select`](select.md). A select
prepared for the [jQuery Chosen](https://harvesthq.github.io/chosen/) plugin
(search box, tag-style multiple choice). It is a [select](select.md) with
`'enableChosen' => true`: same options, same posted value (one string, or an
array with `multiple`), same validation. The core only marks the `<select>`;
**the app loads and starts Chosen**.

## Example

```php
$this->add([
    'name' => 'tag_ids',
    'element' => 'chosen',
    'label' => __('Tags'),
    'multiple' => true,
    'placeholder' => __('Pick some tags'),
    'options' => TableRegistry::get('Tags')->find('list')->toArray(),
]);
```

```smarty
{Form->field name='tag_ids'}
```

```js
// the app's script, after jQuery and chosen.jquery.js
$('select.form-select-chosen').chosen({ width: '100%' });
```

## Options

Everything of [Select](select.md#options) and the
[common options](../elements.md#common-options). Chosen changes one default:

| Option | Type | Default | Effect |
|---|---|---|---|
| `enableChosen` | bool | `true` (always: the element sets it) | class `form-select-chosen` on the `<select>`; `data-placeholder` with the `placeholder` text |

The options are given as for a select: see
[Giving the options](select.md#giving-the-options) (examples assume
`OptionRegistry::valueAsKey(true)`; `find('list')` arrays need it too, or
`'@valueAsKey' => true` as the first key).

## Validation

As [Select](select.md#validation): `required`, value(s) must be options
(`Choose one of the options.`), unless `'onlyOptions' => false`.

## Value

As [Select](select.md#value): a string, or with `multiple` an array without
empty values (`[]` when nothing is chosen).

## Rendering

Widget `select`. Theme `daisyui`, `multiple` and `placeholder`:

```html
<input name="f[ch][]" type="hidden"><select id="f-ch" name="f[ch][]" class="select select-bordered w-full form-select-chosen" multiple aria-describedby="f-ch-error" data-placeholder="Pick some"><optgroup disabled hidden></optgroup><option value="a">A</option><option value="b">B</option></select>
```

A single chosen with a `placeholder` also gets the placeholder option of a
select (value `' '`) as its first option.

## Client side

- The core's form bundle does **not** include Chosen nor start it; load
  jQuery and Chosen in your layout and call `.chosen()` on
  `select.form-select-chosen` (also after adding a group row).
- `nata.form.css` has rules for `.chosen-container` inside `.form-group`
  (border, focus, error colours), so Chosen matches the field.
- Chosen reads `data-placeholder` for its placeholder text.

## Tips

- Without the plugin the field is still a working select (Chosen is an
  enhancement), so the form works if the script fails.
- Chosen takes an option with an empty value as its placeholder; the element's
  placeholder option has the value `' '`. For a single chosen whose "none"
  should look like Chosen's placeholder, give a `''` option instead
  (`['' => ''] + $list`): it replaces the element's placeholder option, and
  `placeholder` still sets `data-placeholder`.
- `'element' => 'select', 'enableChosen' => true` is the same element; use
  it when a subclass of Select (e.g. a [country](country.md)) should be a
  Chosen select.
