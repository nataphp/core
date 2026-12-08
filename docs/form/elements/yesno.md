# Yesno (`'element' => 'yesno'`)

Class `Nata\Form\Element\Yesno`, extends [`Radio`](radio.md). A yes/no
question: two inline radios, "Yes" (value `1`) and "No" (value `0`). With
`'widget' => 'toggle'` it is one switch instead. The browser posts `1` or `0`.
The value is cast to `boolean`, so the model gets `true` or `false`. "No" is
an answer, not an empty field.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Preferences extends Form {

    public function initialize() {
        // Two radios: the user must answer
        $this->add([
            'name' => 'has_pets',
            'element' => 'yesno',
            'label' => __('Do you have pets?'),
            'required' => true,
        ]);

        // One switch: off is "no"
        $this->add([
            'name' => 'newsletter',
            'element' => 'yesno',
            'label' => __('Send me the newsletter'),
            'widget' => 'toggle',
        ]);
    }

}
```

```smarty
{Form->field name='has_pets'}
{Form->field name='newsletter'}
{Form->field name='has_pets' widget='segmented'}   {* the same element as buttons *}
```

## Options

Yesno adds no options. The
[common options](../elements.md#common-options) apply. It fixes what a
[Radio](radio.md) would take from you:

| What | Value |
|---|---|
| value type | `boolean` (set in `initialize()`; `valueType` can still change it) |
| options | `__('Yes')` → `true` (posted `1`), `__('No')` → `false` (posted `0`). They are added at render time and respect `OptionRegistry::valueAsKey()`. |
| `inline` | always `true` |
| `widget` | `radio` by default. `toggle` and `segmented` also work (see Rendering). |

## Validation

| Check | Message (msgid) |
|---|---|
| required and nothing chosen | `This field is required!` |
| an array posted | `Invalid value.` |

`"0"` (No) is not empty, so a required yesno accepts "No". **The value is not
checked against the options**: they are added only at render time. Any other
non-empty value is accepted and cast to `true` (`banana` gives `true`).

With `widget => 'toggle'` a value is always posted (the switch off sends
`0`), so `required` can never fail, and the switch gets no `required`
attribute. With radios, every radio gets `required`.

## Value

No parse and no format. The posted `"1"`/`"0"` is cast to `true`/`false`. A
model value of `true`/`1` checks "Yes" and `false`/`0` checks "No". With no
model value and no default, nothing is checked.

After a submit with **no answer**, the value is cast to `false`, so the form
comes back with the required error **and "No" checked**. The user may not
notice they still have to choose.

## Rendering

Real output, theme `nata`.

Radios, the default widget (`radio`). The label is a `<span>` and the group
has `role="group"`:

```html
<div class="form-group f-news …">
  <div class="nata-field-head …"><span id="f-news-label" class="…">Newsletter</span></div>
  <div id="f-news" role="group" aria-labelledby="f-news-label" aria-describedby="f-news-error">
    <label class="… inline-flex mr-4" for="f-news-0"><input id="f-news-0" name="f[news]" type="radio" value="1" class="…"><span class="…">Yes</span></label>
    <label class="… inline-flex mr-4" for="f-news-1"><input id="f-news-1" name="f[news]" type="radio" value="0" class="…"><span class="…">No</span></label>
  </div>
  <div id="f-news-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

`'widget' => 'toggle'`: one switch, named by the field's label. A hidden `0`
comes first, so "off" is posted:

```html
<div class="nata-field-head …"><label for="f-news" class="…">Newsletter</label></div>
<input name="f[news]" type="hidden" value="0">
<input id="f-news" name="f[news]" type="checkbox" value="1" class="…" role="switch" aria-describedby="f-news-error">
```

In `daisyui` the switch has `class="toggle toggle-primary"`.

`'widget' => 'segmented'`: the two options side by side as buttons
(`role="radiogroup"`). They are still radios, so they work without JavaScript
and with the keyboard:

```html
<div id="f-seg" class="…" role="radiogroup" aria-labelledby="f-seg-label" aria-describedby="f-seg-error">
  <label class="…" for="f-seg-0"><input id="f-seg-0" name="f[seg]" type="radio" value="1" class="…"><span>Yes</span></label>
  <label class="…" for="f-seg-1"><input id="f-seg-1" name="f[seg]" type="radio" value="0" class="…"><span>No</span></label>
</div>
```

## Client side

None. All three widgets are plain form controls.

## Tips

- **Consent or a setting:** use `toggle`. **A question that must be answered:**
  use radios or `segmented` with `required`. A toggle cannot be "not
  answered".
- **A checkbox that must be ticked** (accept the terms) is not a yesno: use a
  [`checkbox`](checkbox.md) with `required`.
- **Other labels, or values checked on the server:** use a [`radio`](radio.md)
  with your own two options and `'valueType' => 'boolean'`. Unlike yesno, a
  value outside the options is refused:

  ```php
  $this->add([
      'name' => 'agrees',
      'element' => 'radio',
      'label' => __('Do you agree?'),
      'inline' => true,
      'valueType' => 'boolean',
      'options' => [1 => __('I agree'), 0 => __('I disagree')],
  ]);
  ```

- Store it in a `TINYINT(1)`/`BOOLEAN` column. The model gets a real `bool`.
