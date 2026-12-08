# Color (`'element' => 'color'`)

Class `Nata\Form\Element\Color`, extends [`Input`](input.md). A colour
picker: `<input type="color">`, the browser's own swatch and picker. It posts
a hexadecimal colour (`#ff0000`) and the model gets that string.

## Example

```php
public function initialize() {
    $this->add([
        'name' => 'brand_color',
        'element' => 'color',
        'label' => __('Brand colour'),
        'value' => '#2563eb',
    ]);
}
```

```smarty
{Form->field name='brand_color'}
```

## Options

The options of [Input](input.md#options); Color adds none. Addons
(`prepend`, `append`…) work, but the length rules, `placeholder` and
`multiple` make no sense on a colour input.

## Validation

- `^#(?:[0-9a-fA-F]{3}){1,2}$`: `#` and 3 or 6 hexadecimal digits, any case.
  Error: **"It must be a valid hexadecimal color code (ex: #000000)."**
- No alpha (`#rrggbbaa`), no `rgb()`, no colour names.
- No constraint attribute besides `required` (`type="color"` is not a text
  type, so no `minlength`/`maxlength`/`pattern`, and no counter).

## Value

- Posted → model: as the browser sends it, which is always `#rrggbb` in
  lowercase. No parse or format of its own.
- Model → field: as stored. The browser needs `#rrggbb`: a stored `#f00`
  or `#FF0000` passes the server's rule, but the browser shows `#f00` as
  black (an invalid value for it).
- Empty: a colour input always has a value; with no value the browser shows
  black and **posts `#000000`**. So `required` never fails from the browser,
  and "no colour" cannot be chosen.

## Rendering

Widget `input`, `type="color"`, theme class `input.color` (in `nata`
`h-10 w-20 cursor-pointer rounded-lg border … p-1`; in `daisyui` `input
input-bordered w-20 p-1`).

```html
<div class="form-group f-brand_color w-full mb-5">
  <div class="nata-field-head mb-1.5"><label for="f-brand_color" class="…">Brand colour</label></div>
  <input id="f-brand_color" name="f[brand_color]" type="color" value="#2563eb" class="h-10 w-20 …" aria-describedby="f-brand_color-error">
  <div id="f-brand_color-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

## Client side

No script of its own; the picker is the browser's.

## Tips

- **Store 6-digit lowercase** (`#2563eb`): give the default that way and, for
  older data, normalise it in `format`, e.g.
  `'format' => fn ($v) => is_string($v) && preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $v, $m) ? strtolower("#$m[1]$m[1]$m[2]$m[2]$m[3]$m[3]") : (is_string($v) ? strtolower($v) : $v)`.
- **An optional colour**: pair it with a checkbox ("Use a custom colour") and
  show the picker with `showWhen`, or treat `#000000` as "none" in a `parse`
  if black is never a real choice: `fn ($v) => $v === '#000000' ? '' : $v`.
  Return `''`, not `null`: a parse that returns `null` is ignored and the
  posted value is kept.
- **Hex typed by hand**: a [text](text.md) with
  `'match' => '/^#[0-9a-fA-F]{6}$/'` (sent to the browser as
  `pattern="#[0-9a-fA-F]{6}"`).
- Choosing among a few fixed colours: a [radio](radio.md) of the colours.
