# Color (`'element' => 'color'`)

Class `Nata\Form\Element\Color`, extends [`Input`](input.md). A colour
field: a text input with the hexadecimal colour and a square of it on the
left, which `nata.form.js` turns into the core's picker. It posts `#rrggbb`
(or nothing) and the model gets that string.

The picker is the same in every browser: a saturation/brightness square, a
hue strip, the new colour over the current one (a click on the current one
goes back to it), H/S/B, R/G/B and hexadecimal fields, the screen eyedropper
where the browser has one (Chrome, Edge), the element's swatches, and
**None** / **Cancel** / **OK**.

## Example

```php
public function initialize() {
    $this->add([
        'name' => 'brand_color',
        'element' => 'color',
        'label' => __('Brand colour'),
        'value' => '#2563eb',
        'swatches' => ['#2563eb', '#16a34a', '#dc2626', '#0f172a'],
    ]);
}
```

```smarty
{Form->field name='brand_color'}
```

## Options

The options of [Input](input.md#options), and:

| Option | Type | Default | |
|---|---|---|---|
| `swatches` | `string[]` | `[]` | Colours offered under the picker (`#rgb` or `#rrggbb`, any case; kept as `#rrggbb`). Anything else throws an `InvalidArgumentException`. |

The browser's own picker instead of the core's: `'attrs' => ['type' =>
'color']` (it keeps the limits below, under **Browser picker**).

## Validation

- `^#(?:[0-9a-fA-F]{3}){1,2}$` after the parse: 3 or 6 hexadecimal digits.
  Error: **"It must be a valid hexadecimal color code (ex: #000000)."**
- No alpha (`#rrggbbaa`), no `rgb()`, no colour names.
- `required` works: the field can be empty.

## Value

- Posted → model: `F00`, `#f00`, `#FF0000` and ` #ff0000 ` are all saved as
  `#ff0000` (`Color::normalize()`). Anything else is kept as posted and
  refused by the validation.
- Model → field: normalized the same way, so a stored `#F00` shows as
  `#ff0000`.
- Empty: posts `''`. The picker's **None** empties the field; it is not
  shown when the field is required.

## Rendering

Widget `color` (`Nata\Form\Widget\Color`), `type="text"`, theme class
`input.color` (in `nata` the input's classes with `w-36 font-mono`; in
`daisyui` `input input-bordered w-36 font-mono`).

```html
<input id="f-brand_color" name="f[brand_color]" type="text" value="#2563eb" class="w-36 … font-mono …"
  data-nata-color autocomplete="off" spellcheck="false" maxlength="7"
  data-swatches="[&quot;#2563eb&quot;,&quot;#16a34a&quot;]">
```

## Client side

`components/colorpicker.js` in `nata.form.js` (`nata.form.components.colorPicker`):

- A click on the field, or ArrowDown, opens the picker; the field can still be
  typed in, and the picker follows.
- Every move writes the field and fires `input`. **OK**, Enter or a click
  outside keep the colour; **Cancel** or Escape put the first one back.
  Closing with a new value fires `change` (live validation, change tracking
  and `showWhen` see it).
- Keyboard: arrows move in the square and the hue strip (Shift: 10 at a
  time), and step the number fields.
- The picker is one element for the page, in the top layer (Popover API), so
  modals and `overflow: hidden` do not cut it; inside a `<dialog>` it opens
  in the dialog.
- `<input type="color" data-nata-color>` is turned into the text field,
  keeping its value.
- Colours of the picker: CSS variables `--nata-colorpicker-bg`, `-fg`,
  `-muted`, `-border`, `-accent` on `.nata-colorpicker` (e.g. for a dark
  theme).
- `colorPicker.open(input)` and `colorPicker.close(keep)` open and close it
  from a script.

Texts (translatable with `generate_i18n_js`): Color picker, Saturation and
brightness, Saturation, Brightness, Hue, New, Current, Hexadecimal, Pick a
color from the screen, None, Cancel, OK.

## Browser picker

With `'attrs' => ['type' => 'color']` the field is `<input type="color">`:

- the browser's picker, which differs a lot between browsers (Firefox on
  Windows opens the old Windows dialog);
- it cannot be empty: with no value it shows black and **posts `#000000`**,
  so `required` never fails;
- it needs `#rrggbb`: the format above takes care of a stored `#f00`.

## Tips

- Choosing among a few fixed colours only: a [radio](radio.md) of the
  colours.
