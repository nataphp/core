# Year (`'element' => 'year'`)

Class `Nata\Form\Element\Year`, extends [`Select`](select.md). A `<select>`
of years, generated from `start` to `end`, newest first by default. The
browser posts the year as text (`"2010"`). The model gets that string, or an
`int` with `'valueType' => 'integer'`.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Vehicle extends Form {

    public function initialize() {
        $this->add([
            'name' => 'registration_year',
            'element' => 'year',
            'label' => __('Year of registration'),
            'start' => 1980,
            'placeholder' => __('-- Select --'),
            'required' => true,
            'valueType' => 'integer',
        ]);
    }

}
```

```smarty
{Form->field name='registration_year'}
```

## Options

The options every element has are in
[common options](../elements.md#common-options). Select's options
(`placeholder`, `multiple`, `enableChosen`…) are on the [Select](select.md)
page.

| Option | Type | Default | Effect |
|---|---|---|---|
| `start` | int | `1920` | First year of the list. |
| `end` | int | the current year (`date('Y')`) | Last year of the list. |
| `sort` | string | `'desc'` | `'desc'`: newest first; `'asc'`: oldest first. |
| `reverse` | bool | | Deprecated, use `sort`. `true` means `'desc'` (already the default). `false` in the configuration is ignored. The setter `reverse(false)` does give `'asc'`. |
| `onlyOptions` (common) | bool | `true` | `false`: any value is accepted, not only the years of the list. |

Getters/setters: `start()`, `end()`, `sort()`.

## Validation

| Check | Message (msgid) |
|---|---|
| required and empty (the placeholder posts `" "`, which is empty) | `This field is required!` |
| an array posted without `multiple` | `Invalid value.` |
| not digits, or outside `start`…`end` (each value, with `multiple`) | `Choose one of the options.` |

With `'onlyOptions' => false` the type's check is skipped entirely, and any
text is accepted. The browser gets `required` when the field is required.

## Value

No parse and no format. The model gets the posted string. Add
`'valueType' => 'integer'` for an integer column. A model value (`2010` or
`'2010'`) selects its option. An empty value is `null`.

## Rendering

The widget is `select`, with the theme class key `select`. The years are
generated as options each time the element renders. Real output, theme
`nata`, `start` 2020, `end` 2022, `sort` `asc`, `placeholder` `Choose`,
value 2021:

```html
<select id="f-y3" name="f[y3]" class="…" aria-describedby="f-y3-error">
  <option value=" ">Choose</option><option value="2020">2020</option>
  <option value="2021" selected>2021</option><option value="2022">2022</option>
</select>
```

## Client side

None. With `enableChosen` (a Select option) the select gets the class
`form-select-chosen`, a hook for the app's own script.

## Tips

- **Give a `placeholder`.** Without one, the first year is preselected and
  posted, so `required` can never fail and a forgotten answer becomes the
  current year.
- **Year of birth:** `'start' => (int)date('Y') - 100, 'end' => (int)date('Y') - 18`.
- **Future years** (a card's expiry): `'start' => (int)date('Y'), 'end' => (int)date('Y') + 10, 'sort' => 'asc'`.
- For a free year with no list, use [`number`](number.md) with `min`/`max`
  and `'thousandsSeparator' => ''`, so that `2.010` is not read as 2010.
