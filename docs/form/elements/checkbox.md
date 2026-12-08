# Checkbox (`'element' => 'checkbox'`)

Class `Nata\Form\Element\Checkbox`, extends `Nata\Form\Element` (see
[Elements](../elements.md)). Two uses, chosen by `multiple`:

- **a list of checkboxes** (the default, `multiple` true): any number of
  options can be checked; it posts an array of the checked values and the model
  gets that array;
- **a single checkbox** (`'multiple' => false` and exactly one option): a yes/no
  box such as "I accept the terms"; it posts the option's value when checked
  and `0` when not (a hidden companion), and the model gets that scalar.

Either can be drawn as switches with `'widget' => 'toggle'`.

> The examples assume `OptionRegistry::valueAsKey(true)` (key = value). With
> the core default (`false`), `[1 => __('I accept')]` posts the text and shows
> `1`: add `'@valueAsKey' => true` as the first key. See
> [Giving the options](select.md#giving-the-options).

## Example

```php
// a single checkbox: multiple false + ONE option
$this->add([
    'name' => 'terms',
    'element' => 'checkbox',
    'label' => __('Terms'),
    'multiple' => false,
    'required' => true,
    'options' => [1 => __('I accept the terms and conditions')],
]);

// a list
$this->add([
    'name' => 'days',
    'element' => 'checkbox',
    'label' => __('Opening days'),
    'inline' => true,
    'options' => ['mon' => __('Mon'), 'tue' => __('Tue'), 'wed' => __('Wed')],
]);

// a switch
$this->add([
    'name' => 'featured',
    'element' => 'checkbox',
    'label' => __('Featured'),
    'multiple' => false,
    'widget' => 'toggle',
    'options' => [1 => __('Show on the home page')],
]);
```

```smarty
{Form->field name='terms'}
{Form->field name='days'}
{Form->field name='featured'}
{Form->field name='newsletter' widget='toggle'}   {* a switch for this render only *}
```

## Options

Common options are in [Elements](../elements.md#common-options); options are
given as for a select, see [Giving the options](select.md#giving-the-options)
(no option groups here). Checkbox's own:

| Option | Type | Default | Effect |
|---|---|---|---|
| `options` | array | none | One option per box. Option keys `description` and `icon` add a help line and an image to the box's text. |
| `multiple` | bool | `true` | `true`: a list, name `f[x][]`, value an array. `false`: a single box (when there is one option), name `f[x]`, value a scalar, with a hidden `0`. |
| `inline` | bool | `false` | Boxes side by side: theme class `choice.inline` added to each `<label>`. |
| `widget` | string | `checkbox` | `toggle`: each box is a switch (`role="switch"`, theme class `toggle`). |

`$element->multiple()`, `->inline()` are getters/setters.

## Validation

- **Single box, `required`**: unchecked posts `0`, which counts as empty, so
  `This field is required!`. Use it for "you must accept". (If `0` is itself
  one of the options, it is an answer, not empty.)
- **List, `required`**: at least one box checked, else `This field is required!`.
- **Each value must be an option**: `Choose one of the options.` (a forged
  value), unless `'onlyOptions' => false`.
- Constraint attributes: on a single box, `required`, `aria-describedby` and
  `aria-invalid` go to the `<input>`. On a list `required` is **not** put on
  the boxes (the browser would ask for all of them); the group gets
  `role="group"` and the aria attributes.

## Value

| | Posted | Model gets |
|---|---|---|
| single, checked | `f[terms]=0` (hidden) then `f[terms]=1` | `'1'` (the option's value) |
| single, unchecked | `f[terms]=0` | `0` |
| list | `f[days][]=` (hidden) + `f[days][]=mon` … | `['', 'mon', …]` |
| list, nothing checked | `f[days][]=` | `['']` |

- The single box's hidden input carries `0` so that "unchecked" is sent and
  saved (a plain unchecked checkbox sends nothing). If a client sends both
  values as an array, the element keeps the last one (the box's state).
- **The list keeps the empty value of its hidden input** (`['', 'tue']`); a
  select does not. Filter it if you store the array as is, see Tips.
- The model value checks the boxes: a scalar for a single box, an array for a
  list.

## Rendering

Widget `checkbox` (theme classes `checkbox` on each input, `choice` on each
`<label>`, `choice.label` on the text; `choices` on the list). The field's
label is a `<span id="…-label">` (a box has its own `<label>`): for a list it
names the group with `aria-labelledby`; with the theme option
`'groups' => 'fieldset'` the list is a `<fieldset>` with a `<legend>`.
Real output, theme `nata`:

```html
<!-- single, required -->
<div class="form-group f-terms w-full mb-5"><div class="nata-field-head mb-1.5"><span id="f-terms-label" class="block text-sm font-medium text-gray-700">Terms<span class="text-red-500 ml-0.5" aria-hidden="true">*</span></span></div><label class="…" for="f-terms-0"><input id="f-terms-0-hidden" name="f[terms]" type="hidden" value="0"><input id="f-terms-0" name="f[terms]" type="checkbox" value="1" class="…" required aria-describedby="f-terms-error"><span class="text-sm text-gray-700">I accept the terms</span></label><div id="f-terms-error" class="nata-field-error"><span data-nata-form-error-message></span></div></div>

<!-- list, inline, 'mon' checked -->
<div id="f-days" role="group" aria-labelledby="f-days-label" aria-describedby="f-days-error"><input name="f[days][]" type="hidden"><label class="…" for="f-days-0"><input id="f-days-0" name="f[days][]" type="checkbox" value="mon" class="…" checked><span class="text-sm text-gray-700">Mon</span></label><label class="…" for="f-days-1"><input id="f-days-1" name="f[days][]" type="checkbox" value="tue" class="…"><span class="text-sm text-gray-700">Tue</span></label></div>

<!-- options with description, icon and disabled -->
<label class="…" for="f-plans-0"><input id="f-plans-0" name="f[plans][]" type="checkbox" value="basic" class="…"><img class="w-8 h-8 object-cover rounded shrink-0" src="/img/basic.png" alt=""><span class="flex flex-col gap-0.5 min-w-0"><span class="text-sm font-medium text-gray-900">Basic</span><span class="text-xs text-gray-500">For one user</span></span></label><label class="…" for="f-plans-1"><input id="f-plans-1" name="f[plans][]" type="checkbox" value="pro" class="…" disabled><span class="text-sm text-gray-700">Pro</span></label>

<!-- single, widget toggle -->
<label class="…" for="f-featured-0"><input id="f-featured-0-hidden" name="f[featured]" type="hidden" value="0"><input id="f-featured-0" name="f[featured]" type="checkbox" value="1" class="…" role="switch" aria-describedby="f-featured-error"><span class="text-sm text-gray-700">Featured on the home page</span></label>
```

With a description or an icon the text is `choice.text` with `choice.title`
and `choice.description` inside, and the image has `choice.icon`; a disabled
option's label gets `choice.disabled`. In `daisyui` the input is
`checkbox checkbox-primary` (`toggle toggle-primary` as a switch) and the
label `label cursor-pointer justify-start gap-3 py-2`.

**"(optional)" cue**: a theme with `optionalCue` shows it on fields that are
not required, but never on a checkbox of one option (single, or a list of
one) nor on a switch: unchecked is an answer there. A list of several boxes
gets it.

## Client side

- No script is needed: the boxes post natively.
- [Visual options](../javascript.md): an option with `attrs` `data-image` or
  `data-color` (`'attrs' => ['data' => ['image' => '/img/red.png']]`) is
  drawn as a picture or colour panel by `nata.form.js`, the box hidden. The
  panel sits inside the option's `<label>`, so a click checks the box. The
  `selected` class on panels is exclusive (made for radios): with checkboxes
  only the last clicked panel looks selected.
- Change detection and live validation work on the group
  ([JavaScript](../javascript.md)). A checkbox itself can be shown or hidden
  by another field (`showWhen`/`hideWhen` on the checkbox), but **another field
  cannot depend on a checkbox**: `showwhen.js` reads `.value` of the element
  with the field's id, which for a list is the group `<div>` and for a single
  box does not exist (its input is `<id>-0`). Toggle such fields with your own
  script on the box's `change` event.

## Tips

- **A single checkbox needs both `'multiple' => false` and exactly one
  option.** With the default `multiple` it posts `[]`/`['1']` (an array) even
  with one option; with two options and `multiple` false it is still drawn as
  a list but named `f[x]` (only the last checked box would arrive).
- **Store a list without the empty value**: either a select multiple (which
  cleans it), or a `parse` callback for when something is checked
  (`'parse' => fn($v) => array_values(array_filter((array)$v, 'strlen'))`);
  with nothing checked the value stays `['']` (parse does not run on an empty
  value), so also handle it where you save (e.g. a `beforeMarshal`).
- **Yes/no as an answer**: a single checkbox stores `1`/`0`. For an explicit
  "Yes"/"No" choice where "not answered" differs from "no", use a
  [radio](radio.md) or [yesno](yesno.md) (which can also be drawn as a switch).
- **Value `0` as an option**: `[0 => __('None')]` in a single box is an
  answer, not "unchecked", so it cannot be both.
- **Option groups** are not supported (they fail); use separate fields, or a
  [select](select.md) multiple.
- **Label text vs box text**: the field label (`'label'`) is the question;
  the option text is what is checked. For a lone box you can drop the field
  label (`'label' => false`): the box's text names it.
- `(string)$element` fails (`TypeError`) on an empty value and on a list;
  read `$element->value()`.
