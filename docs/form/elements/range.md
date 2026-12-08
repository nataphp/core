# Range (`'element' => 'range'`)

Class `Nata\Form\Element\Range`, extends [`Input`](input.md). A slider: the
browser's `<input type="range">`. It suits values where the exact number
matters less than its position: volume, priority, a 0 to 10 score. The
browser posts the number as text (`"7"`). The model gets that text, or an
`int`/`float` when you set `valueType`.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Survey extends Form {

    public function initialize() {
        $this->add([
            'name' => 'satisfaction',
            'element' => 'range',
            'label' => __('How satisfied are you?'),
            'min' => 0,
            'max' => 10,
            'step' => 1,
            'value' => 5,
            'valueType' => 'integer',
            'options' => [
                ['value' => 0, 'label' => __('Not at all')],
                ['value' => 5, 'label' => __('Neutral')],
                ['value' => 10, 'label' => __('Very')],
            ],
        ]);
    }

}
```

```smarty
{Form->field name='satisfaction'}
```

## Options

The options every element has are in
[common options](../elements.md#common-options).

| Option | Type | Default | Effect |
|---|---|---|---|
| `min` | int\|float | `null` | The `min` attribute, and the lowest value accepted. Not set: the attribute is left out and the server uses `0`, as the browser does. |
| `max` | int\|float | `null` | The `max` attribute, and the highest value accepted. Not set: left out, the server uses `100`. |
| `step` | int\|float | `null` | The `step` attribute only. The server does not check it. |
| `options` | array | `null` | Tick marks: a `<datalist>` linked with `list`. The value is not limited to them. |

Range does not read Input's own options. `prepend`, `append`,
`prependButton`, `appendButton`, `placeholder`, `multiple` and `clearUrl` are
ignored: its `initialize()` does not call the parent's. For the same reason
`allowHtml` has no effect on it.

## Validation

| Check | Message (msgid) |
|---|---|
| required and empty | `This field is required!` |
| an array posted | `Invalid value.` |
| not numeric | `Must be a number.` |
| under `min` or over `max` (0 and 100 when not set) | `Must be between %s and %s.` |

The ticks in `options` are not checked, and neither is `step`: `3.5` passes
with `'step' => 1`. The browser gets `min`, `max` and `step` (when set) and
`required`.

## Value

No parse and no format of its own. The value is posted with a `.` decimal
point whatever the locale, and the model gets that text. Add
`'valueType' => 'integer'` (or `'float'`) to get a number. An empty value is
`null`.

## Rendering

The widget is `range`, with the theme class key `input.range`: an `<input
type="range">`, followed by a `<datalist>` when there are `options`. Real
output, theme `nata`:

```html
<div class="form-group f-vol …">
  <div class="nata-field-head …"><label for="f-vol" class="…">Volume</label></div>
  <input id="f-vol" name="f[vol]" type="range" value="4" class="w-full h-2 … accent-blue-600 …"
         min="0" max="10" step="1" aria-describedby="f-vol-error">
  <div id="f-vol-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

With tick marks (`options` 0/Low, 100/High), the control is:

```html
<input id="f-r" name="f[r]" type="range" class="…" list="f-r-tickmarks" aria-describedby="f-r-error">
<datalist id="f-r-tickmarks"><option value="0" label="Low"><option value="100" label="High"></datalist>
```

In the `daisyui` theme the class is `range range-primary`.

## Client side

None. It is the browser's own control.

## Tips

- **A slider always posts a value.** With no `value`, the browser starts in
  the middle and posts it even if the user never moved it, so `required`
  never fails. Give a sensible `value`. If "not answered" must be possible,
  use a [`radio`](radio.md) or a [`select`](select.md) instead.
- **Show the current number.** The control has no visible value. Put it next
  to the slider with a small script on `input`, for example with an `<output>`
  in your template.
- **Option format.** The list form (`['value' => …, 'label' => …]`) in the
  example works whatever the app's `OptionRegistry::valueAsKey()` setting.
  The short form `[label => value]` flips when `valueAsKey` is on. See
  [Things to know](../elements.md#things-to-know).
