# Radio (`'element' => 'radio'`)

Class `Nata\Form\Element\Radio`, extends `Nata\Form\Element` (see
[Elements](../elements.md)). One choice among a few visible options: a group
of radio buttons, or a segmented control, or (with two options) one switch.
It posts the value of the checked option (one string; nothing when none is
checked) and the model gets that string. [Yesno](yesno.md) and
[Gender](gender.md) are radios with their options built in.

> The examples assume `OptionRegistry::valueAsKey(true)` (key = value). With
> the core default (`false`), add `'@valueAsKey' => true` as the first key of
> `options`. See [Giving the options](select.md#giving-the-options).

## Example

```php
$this->add([
    'name' => 'size',
    'element' => 'radio',
    'label' => __('Size'),
    'required' => true,
    'value' => 'm',                                   // checked on a new record
    'options' => ['s' => __('Small'), 'm' => __('Medium'), 'l' => __('Large')],
]);

$this->add([
    'name' => 'view',
    'element' => 'radio',
    'label' => __('View'),
    'widget' => 'segmented',                          // buttons side by side
    'options' => ['list' => __('List'), 'grid' => __('Grid')],
]);

$this->add([
    'name' => 'active',
    'element' => 'radio',
    'label' => __('Active'),
    'widget' => 'toggle',                             // one switch: on = first option
    'options' => [1 => __('Yes'), 0 => __('No')],
]);
```

```smarty
{Form->field name='size'}
{Form->field name='view'}
{Form->field name='size' widget='segmented'}      {* for this render only *}
```

## Options

Common options are in [Elements](../elements.md#common-options); options are
given as in [Giving the options](select.md#giving-the-options) (no option
groups). Radio's own:

| Option | Type | Default | Effect |
|---|---|---|---|
| `options` | array | none | One radio per option; `description`, `icon`, `disabled`, `attrs` per option as for checkboxes. |
| `inline` | bool | `false` | Radios side by side: theme class `choice.inline` on each `<label>`. |
| `widget` | string | `radio` | `segmented`: a segmented control. `toggle`: one switch when there are **two** options. |

`$element->inline()` is a getter/setter.

## Validation

- `required`: none checked (or `''` posted) gives `This field is required!`;
  `0` is an answer.
- **The value must be an option**: `Choose one of the options.`, unless
  `'onlyOptions' => false`.
- An array posted (`f[size][]=s`): `Invalid value.`
- Constraint attributes: `required` on **each** radio (a group is required as
  a whole by the browser). On the toggle switch there is no `required` ("off"
  is an answer).

## Value

| | Posted | Model gets |
|---|---|---|
| a radio checked | `f[size]=m` | `'m'` |
| none checked | nothing | `null` (an existing value is replaced by `null`) |
| toggle on / off | `f[active]=0` (hidden) then `f[active]=1` / only the hidden | first option's value / second option's value |

A radio group cannot be unchecked by the user, so "none" happens only when
nothing was checked from the start. Give a default with `'value' => …`, or
add a "None" option (`'' => __('None')`), if every record needs an answer.

## Rendering

Widgets: `radio` (default), `segmented`, `toggle`. Theme classes: `radio` on
each input, `choice`/`choice.inline`/`choice.label` as for checkboxes;
`segmented`, `segmented.option`, `segmented.input`; `toggle`. The field label
is a `<span id="…-label">` naming the group (`aria-labelledby`), or a
`<legend>` in a theme with `'groups' => 'fieldset'`. Real output, theme
`nata`:

```html
<!-- radio, required, 'm' checked -->
<div class="form-group f-size w-full mb-5"><div class="nata-field-head mb-1.5"><span id="f-size-label" class="block text-sm font-medium text-gray-700">Size<span class="text-red-500 ml-0.5" aria-hidden="true">*</span></span></div><div id="f-size" role="group" aria-labelledby="f-size-label" aria-describedby="f-size-error"><label class="…" for="f-size-0"><input id="f-size-0" name="f[size]" type="radio" value="s" class="…" required><span class="text-sm text-gray-700">Small</span></label><label class="…" for="f-size-1"><input id="f-size-1" name="f[size]" type="radio" value="m" class="…" checked required><span class="text-sm text-gray-700">Medium</span></label><label class="…" for="f-size-2"><input id="f-size-2" name="f[size]" type="radio" value="l" class="…" required><span class="text-sm text-gray-700">Large</span></label></div><div id="f-size-error" class="nata-field-error"><span data-nata-form-error-message></span></div></div>

<!-- widget segmented: still radios (sr-only), each in a <label> styled by has-[:checked] -->
<div id="f-view" class="…" role="radiogroup" aria-labelledby="f-view-label" aria-describedby="f-view-error"><label class="…" for="f-view-0"><input id="f-view-0" name="f[view]" type="radio" value="list" class="sr-only" checked><span>List</span></label><label class="…" for="f-view-1"><input id="f-view-1" name="f[view]" type="radio" value="grid" class="sr-only"><span>Grid</span></label></div>

<!-- widget toggle, two options: one switch named by the field's <label for> -->
<div class="form-group f-active w-full mb-5"><div class="nata-field-head mb-1.5"><label for="f-active" class="block text-sm font-medium text-gray-700">Active</label></div><input name="f[active]" type="hidden" value="0"><input id="f-active" name="f[active]" type="checkbox" value="1" class="…" role="switch" checked aria-describedby="f-active-error"><div id="f-active-error" class="nata-field-error"><span data-nata-form-error-message></span></div></div>
```

In `daisyui`: radios `radio radio-primary`, the segmented group `join` with
`join-item btn btn-sm …` options, the switch `toggle toggle-primary`.

The segmented control shows only the option's text (no description or icon).
The switch shows no option text: the field's label names it, so give the
field a `label`. The "(optional)" cue is not shown on the switch.

## Client side

- No script needed: radios, segmented and switch post natively and work with
  the keyboard.
- [Visual options](../javascript.md): options with `attrs` `data-image` or
  `data-color` become picture/colour panels (`nata.form.js`), one selected at
  a time.
- Live validation (`liveValidate`) works on the group. **`showWhen`/`hideWhen`
  of other fields cannot watch a radio group**: `showwhen.js` reads `.value`
  of the element with the field's id, which is the group `<div>` (undefined);
  write a small `change` listener instead. A radio field itself can be
  shown/hidden by another field.

## Tips

- **Toggle only with two options.** With three or more, `toggle` draws one
  switch per option, all with the same name: several can be on and only the
  last is posted. Use `segmented` for short lists.
- **Toggle order**: the first option is "on", the second "off". Write
  `[1 => __('Yes'), 0 => __('No')]`, not the other way.
- **Radio or select?** Up to about five short options: radio (all visible,
  one click). More: [select](select.md). Two exclusive states shown as one
  control: `segmented` or `toggle`.
- **Radio or checkbox?** A required yes/no where "not answered" matters:
  radio or [yesno](yesno.md). An optional on/off flag: a single
  [checkbox](checkbox.md).
- Option groups are not supported (they fail with
  `Call to undefined method OptionGroup::id()`).
- `(string)$element` gives the checked option's text, but throws a
  `TypeError` when the value is empty, `'0'`, or not an option; read
  `$element->value()` instead.
