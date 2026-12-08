# Time (`'element' => 'time'`)

Class `Nata\Form\Element\Time`, extends [`BaseTime`](baseTime.md). A time of
day, without date (an opening hour, a reminder time). The user picks it in
the JavaScript picker (flatpickr's time selector, no calendar) or in the
browser's own `<input type="time">`. The server checks it is a time; the
model gets **the text as posted** (`'09:05'`, `'09:05:30'`, `'2:30 pm'`).

## Example

```php
$this->add([
    'name' => 'opens_at',
    'element' => 'time',
    'label' => __('Opens at'),
    'step' => 30,            // every half hour
    'minTime' => '08:00',
    'maxTime' => '20:00',
    'datePicker' => false,   // the browser's own input
    'required' => true,
]);
```

```smarty
{Form->field name='opens_at'}
```

## Options

The date options are [BaseTime's](baseTime.md#options) and the common ones
are on [the elements page](../elements.md#common-options). What `time` does
with them:

| Option | Type | Default | Effect |
|---|---|---|---|
| `dateFormat` | string | `'H:i'` | How a model value is shown (`value()`, the picker's `data-format`). It is not checked against what is posted. |
| `step` | int | `null` | The `step` attribute (up to 30: minutes, above: seconds; `30` → `step="1800"`), and the times of `data-allow-times`. |
| `minTime`, `maxTime` | string (`'H:i'`, `'8:00'`)\|`Time` | `null` | The native input's `min`/`max`, written as `HH:MM`; the hours of `data-allow-times`. Not validated. |
| `min`, `max` | string | `null` | The native `min`/`max` when there is no `minTime`/`maxTime`; with the picker, written as the `min`/`max` attributes as given. Not validated. |
| `timezone` | string | `null` | Not used: a time has no timezone here. |
| `minDate`, `maxDate`, `disabledPast`, `disabledFuture`, `regex` | | | Not used by `time`. |

## Validation

1. empty: the required message when `required`, else valid;
2. an array: `Invalid value.`;
3. the posted text must be a time (`Validation::time()`): 24 hours with two
   digits for the hour, optional seconds (`09:05`, `09:05:30`, `23:59`), or
   12 hours with am/pm (`2:30 pm`, `2:30PM`):
   `Must be a valid time in the format %s.` (`%s` is `dateFormat`).

`9:05` (one digit, 24 hours) and `25:00` are refused. No bound (`minTime`,
`maxTime`, `min`, `max`) and no `step` is checked by the server.

Constraint attributes: `required`, and `step`; `min`/`max` with the native
input (and with the picker when `min`/`max` are given).

## Value

**Parse (UI → model).** None: the model gets the posted text as is
(`'09:05'` from the browser, `'09:05:30'`, `'2:30 pm'` typed in the picker).
Add a `parse` callback for one format:

```php
'parse' => fn ($value) => is_string($value) && ($t = strtotime($value)) !== false ? date('H:i:s', $t) : $value,
```

The model then gets `14:30:00` for `2:30 pm`, and `9:05`, refused without
it, becomes `09:05:00`; `soon` is still refused.

**Format (model → UI).** A `Time`/`DateTime` is shown in `dateFormat`; a
string (`'09:05:00'` from a `TIME` column) is read with `strtotime()` and
shown in `dateFormat` (`09:05`); an empty or unreadable value is shown as
is.

**The browser's format.** The native input's `value`, `min` and `max` are
`H:i`, whatever `dateFormat` is (`'2:30 pm'` with `dateFormat` `g:i a` is
written `14:30`).

## Rendering

The widget is `input`, `type="time"`, theme class key `input.time` (falls
back to `input`).

**Picker** (theme `nata`, `step` 30, `minTime` 08:00, `maxTime` 12:00):

```html
<input id="f-opens" name="f[opens]" type="time" class="… form-datetimepicker"
       autocomplete="off" step="1800" aria-describedby="f-opens-error"
       data-autoclose="true" data-format="H:i" data-font-awesome="true"
       data-allow-times="[&quot;8:00&quot;,&quot;8:30&quot;,…,&quot;12:00&quot;]">
```

**Native** (same options, `'datePicker' => false`):

```html
<input id="f-opens_nat" name="f[opens_nat]" type="time" class="…"
       min="08:00" max="12:00" step="1800" aria-describedby="f-opens_nat-error">
```

The full field is as for [date](date.md#rendering).

## Client side

The same script as [date](date.md#client-side). A format without date
letters gives flatpickr's time selector without a calendar (`noCalendar`),
24 hours when the format has `H`. `data-allow-times` and `step` are not
read: the picker's minutes move by flatpickr's default, and any time can be
typed. On phones and tablets flatpickr is not started and the field is the
browser's `type="time"`.

## Tips

- **Use the native input when `step` or the bounds matter**: only the
  browser's `type="time"` uses `step`, `min` and `max`; the picker ignores
  them. The server checks none of them, so a request made by hand gets
  through: add a `validation` rule (see
  [Custom validation](../elements.md#custom-validation)).
- **`step` up to 30 is minutes.** `'step' => 45` is 45 seconds; write
  `2700` for 45 minutes.
- **A 12-hour `dateFormat` with the picker** (`g:i a`) prints `value="2:30
  pm"` on a `type="time"`, which a desktop browser refuses before the picker
  starts; keep `H:i` with the picker, or use the native input, which the
  browser shows in 12 hours where the user's locale does.
- **Store a normalized value**: since there is no parse, `2:30 pm` and
  `14:30` reach the model as typed. With the native input the browser always
  posts `HH:MM` (or `HH:MM:SS` with a step under a minute).
