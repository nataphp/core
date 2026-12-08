# Month (`'element' => 'month'`)

Class `Nata\Form\Element\Month`, extends [`Input`](input.md) (not
[`BaseTime`](baseTime.md): none of the date options, no picker). A month of a
year (a billing period, a card's expiry). It is always the browser's own
`<input type="month">`, which posts `YYYY-MM`; the server checks it against
`dateFormat` and the model gets **the posted text** (`'2026-05'`).

## Example

```php
$this->add([
    'name' => 'period',
    'element' => 'month',
    'label' => __('Period'),
    'required' => true,
]);
```

```smarty
{Form->field name='period'}
```

## Options

The common options are on [the elements page](../elements.md#common-options)
and Input's on [its page](input.md). `month` adds:

| Option | Type | Default | Effect |
|---|---|---|---|
| `dateFormat` | string | `'Y-m'` | The format the posted text is checked against (`Validation::date()`, separators taken out). Method `dateFormat()`. Keep the default: it is the format the browser posts. |

`datePicker`, `minDate`, `maxDate`, `min`, `max`, `step` and `timezone` are
not options of `month` (they are ignored). Constraint attributes the browser
knows for a month (`min="2026-01"`) can be given in `attrs`; the server does
not check them.

## Validation

1. empty: the required message when `required`, else valid;
2. an array: `Invalid value.`;
3. a month of `dateFormat`: `Must be a valid date in the format "%s".`
   (`%s` is `dateFormat`). With the common `match` rule, that expression
   replaces the check.

| Posted | Error |
|---|---|
| `2026-05` | none |
| `2026-13` | `Must be a valid date in the format "Y-m".` |
| `1999-05` | `Must be a valid date in the format "Y-m".` (see Tips) |

## Value

No parse and no format: the model gets the posted text, and the model's
value is written in `value="…"` as is. For a `DATE` column, convert both ways:

```php
'parse' => fn ($month) => is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month) ? $month . '-01' : $month,
'format' => fn ($date) => is_string($date) ? substr($date, 0, 7) : $date,
```

The validation checks what `parse` returns, so `2026-05-01` must still pass
`dateFormat` `Y-m`: it does not. Validate the posted text instead with the
`match` rule (`'match' => '/^\d{4}-(0[1-9]|1[0-2])(-01)?$/'`), or convert in
the controller.

## Rendering

The widget is `input`, `type="month"`, theme class key `input.month` (falls
back to `input`). Theme `nata`:

```html
<div class="form-group f-period …">
  <div class="nata-field-head …"><label for="f-period" class="…">Period</label></div>
  <input id="f-period" name="f[period]" type="month" class="…" aria-describedby="f-period-error">
  <div id="f-period-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

## Client side

No script: the browser's month input. Where it has none (Firefox and Safari
on the desktop), the field is a text box and the user types `2026-05`.

## Tips

- **Years before 2000 are refused** with the default `dateFormat`: the
  expression behind `Y-m` in `Validation::date()` reads `19xx` alone as a
  year without month. For birth months or old records use `match`
  (`'match' => '/^\d{4}-(0[1-9]|1[0-2])$/'`), which replaces the check.
- **Other formats do not work**: `m/Y` refuses every value (there is no
  `mY` expression in `Validation::date()`), and the browser posts `Y-m`
  anyway.
- Give a placeholder (`'placeholder' => 'YYYY-MM'`) for the browsers that
  show a text box.
