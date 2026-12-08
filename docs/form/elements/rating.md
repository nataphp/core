# Rating (`'element' => 'rating'`)

Class `Nata\Form\Element\Rating`, extends [`Input`](input.md). A row of five
stars. The server renders a hidden input. In the browser, a script draws the
stars (RateYo, a jQuery plugin) and writes the chosen rating into that input.
The browser posts the rating as text (`"4"`, `"3.5"`). The model gets that
text, or a number with `valueType`. Disabled, it shows the stars without a
control: a way to display a score.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Review extends Form {

    public function initialize() {
        $this->add([
            'name' => 'stars',
            'element' => 'rating',
            'label' => __('Your rating'),
            'required' => true,
            'fullStar' => true,
            'starSize' => '28px',
            'valueType' => 'integer',
        ]);
    }

}
```

```smarty
{Form->field name='stars'}
```

## Options

The options every element has are in
[common options](../elements.md#common-options).

| Option | Type | Default | Effect |
|---|---|---|---|
| `fullStar` | bool | `null` (half stars allowed) | Only whole stars: `data-full-star`. The server then refuses `3.5`. |
| `precision` | int | `1` | Decimal places of the rating the script writes: `data-precision`. Only written when given. |
| `starSize` | string | `'20px'` | Width of each star: `data-star-width`. Only written when given (otherwise RateYo uses its own default). |

Rating does not read Input's own options. `prepend`, `append`, `placeholder`,
`multiple` and so on are ignored: its `initialize()` does not call the
parent's. For the same reason `allowHtml` has no effect on it.

Each option has a getter/setter of the same name (`$element->fullStar(true)`).

## Validation

| Check | Message (msgid) |
|---|---|
| required and empty | `This field is required!` |
| an array posted | `Invalid value.` |
| not numeric, under 0, over 5, or a fraction with `fullStar` | `Must be a rating from 0 to 5.` |

The range 0 to 5 is fixed. No constraint attributes reach the browser: the
control is a hidden input, and the widget removes `placeholder`, `minlength`,
`maxlength` and `pattern`.

## Value

No parse and no format. The model gets the posted text (`"3.5"`). Add
`'valueType' => 'float'` (or `'integer'` with `fullStar`) to get a number. The
current value is written to `data-rating` for the script. An empty value is
`null`, and a disabled field with no value shows 0 stars.

## Rendering

The widget is `rating`. It is not a labelable control, so the label is a
`<span id="…-label">` and the input gets `aria-labelledby`. The core adds the
class `form-rating`, the hook of the script. The themes add no class of their
own. Real output, theme `nata`, value 3.5:

```html
<div class="form-group f-stars …">
  <div class="nata-field-head …"><span id="f-stars-label" class="…">Rating</span></div>
  <input id="f-stars" name="f[stars]" type="hidden" value="3.5" class="form-rating"
         aria-labelledby="f-stars-label" aria-describedby="f-stars-error" data-rating="3.5">
  <div id="f-stars-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

With `starSize`, `precision` and `fullStar`:

```html
<input id="f-stars2" name="f[stars2]" type="hidden" class="form-rating" …
       data-star-width="32px" data-full-star="true" data-precision="2">
```

Disabled (`'disabled' => true`), it is a `<span>` that is not posted, with
`data-read-only="true"` and a light grey for the empty stars:

```html
<span id="f-stars" class="form-rating" aria-labelledby="f-stars-label" aria-describedby="f-stars-error"
      data-read-only="true" data-normal-fill="#efefef" data-rating="4"></span>
```

## Client side

`nata.form.js` (`components/rating.js`) finds `.form-rating:not(.set)` and:

- needs **jQuery** on the page. Without it, it logs `NataForm rating: jQuery
  required for RateYo — skipping` and the field shows **nothing**: a hidden
  input has no look of its own;
- loads RateYo from `{baseUrl}/vendor/nata/vendor/rateYo/jquery.rateyo.min.js`
  and `.css`. **These files are not in the core's `frontend/dist`**, so the app
  must publish them at that path;
- passes every `data-*` of the input to RateYo as options (jQuery's `.data()`,
  camelCased): `rating`, `starWidth`, `fullStar`, `precision`, `readOnly`,
  `normalFill`. Other RateYo options go through `attrs`, e.g.
  `'attrs' => ['data-rated-fill' => '#f59e0b']`;
- interactive: inserts a `<div>` after the input, draws the stars there and
  copies the rating into the input on `rateyo.set`. Read-only: draws the stars
  in the `<span>` itself.

## Tips

- **Display only:** `'disabled' => true` with the score as `value` or model
  data. Nothing is posted. Do not use `readOnly` for this: it also renders a
  `<span>`, but without `data-read-only`, so the script treats it as
  interactive and adds a second, clickable row of stars after it.
- **Whole stars stored as an integer:** `'fullStar' => true, 'valueType' =>
  'integer'`.
- Do not change the number of stars with `data-num-stars`. The server only
  accepts 0 to 5.
- If your app has no jQuery, use a [`radio`](radio.md) of 1 to 5 with
  `'widget' => 'segmented'`. It works without JavaScript and with the
  keyboard.
