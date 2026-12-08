# Datetime (`'element' => 'datetime'`)

Class `Nata\Form\Element\Datetime`, extends [`BaseTime`](baseTime.md). A date
and a time of day (an appointment, the start of an event). The user picks it
in the JavaScript picker (flatpickr, calendar and time) or in the browser's
own `<input type="datetime-local">`. The server reads the posted text in the
user's locale and `timezone`, and the model gets a **`Nata\I18n\Time`** in
that timezone. [`datetimelocal`](datetimelocal.md) is the same element under
another key.

## Example

```php
// src/Form/Event.php
namespace App\Form;

use Nata\Form\Form;

class Event extends Form {

    public function initialize() {
        $this->add([
            'name' => 'starts_at',
            'element' => 'datetime',
            'label' => __('Starts at'),
            'timezone' => 'Europe/Lisbon',  // read and shown in Lisbon time
            'step' => 15,                   // every 15 minutes
            'disabledPast' => true,
            'required' => true,
        ]);
    }

}
```

```smarty
{Form->field name='starts_at'}
```

## Options

The date options are [BaseTime's](baseTime.md#options) and the common ones
are on [the elements page](../elements.md#common-options). What `datetime`
does with them:

| Option | Type | Default | Effect |
|---|---|---|---|
| `dateFormat` | string | `'Y-m-d H:i'` | How the value is shown (`value()`, the picker's `data-format`) and the format the posted text is checked against. **Keep a date part of `Y-m-d`** (see Validation). |
| `timezone` | string | `null` (the app's) | The posted text is read in this timezone, and the model's value is shown in it (a string from the model is read as UTC). |
| `step` | int | `null` | The `step` attribute (up to 30: minutes, above: seconds). The native input steps its minutes by it; the picker gets `data-allow-times`, which its script does not read. |
| `minDate`, `maxDate` | string\|`Time` | `null` | Bounds for the picker (`data-min-date`/`data-max-date`, in `Y-m-d`) and the native input (`min`/`max`, `Y-m-d\TH:i`). **Not validated on the server.** |
| `minTime`, `maxTime` | string (`'H:i'`) | `null` | The picker's `data-min-time`/`data-max-time` and the hours of `data-allow-times` (unused by the script). Not in the native input, not validated. |
| `min`, `max`, `disabledPast`, `disabledFuture` | | `null` | Bounds of the markup, as in [BaseTime](baseTime.md#what-each-bound-becomes). Not validated. |
| `regex` | | | Not used by `datetime`. |

## Validation

1. empty: the required message when `required`, else valid;
2. an array: `Invalid value.`;
3. the parsed value must be a date and time (the parse could read it):
   `Must be a valid date and time in the format %s.` (`%s` is `dateFormat`);
4. the text as posted must be a date and a time of `dateFormat`
   (`Validation::datetime()`, a `T` read as a space; the common `match` rule,
   when set, replaces the check of the date part):
   `Must be a valid date and time format.`

No bound is checked by the server: `minDate`, `maxDate`, `minTime`,
`maxTime`, `disabledPast` and `disabledFuture` only shape the picker and the
browser's input.

Real output (locale `en`, default `dateFormat`):

| Posted | Error |
|---|---|
| `2026-12-08T10:30` (native) | none |
| `2026-12-08 10:30` (picker) | none |
| `tomorrow` | `Must be a valid date and time in the format Y-m-d H:i.` |
| `08/12/2026 14:30` | `Must be a valid date and time format.` (also in `pt`) |
| `2026-12-08 14:30` with `dateFormat` `d/m/Y H:i` | `Must be a valid date and time format.` |

Constraint attributes: `required`, and with the native input `min`, `max`
and `step`; the picker gets `step` and its bounds as `data-*`.

## Value

**Parse (UI → model).** The posted text is read by
`Nata\I18n\Time\LocalizedDateParser` in the user's locale and in `timezone`
(not with `dateFormat`): `2026-12-08T10:30`, `2026-12-08 10:30`,
`08-12-2026 14:30`. The result is a `Nata\I18n\Time`; a text it cannot read
is left for the validation to refuse.

**Model.** A `Nata\I18n\Time` in the element's `timezone` (`2026-07-08 10:30
Europe/Lisbon`), or in the app's when there is none. How it is stored (and
in which timezone) is the ORM's job.

**Format (model → UI).** A `Time` is converted to `timezone` and shown in
`dateFormat`; a string is read **as UTC** first: a model value
`'2026-07-08 10:30:00'` with `'timezone' => 'Europe/Lisbon'` is shown as
`2026-07-08 11:30`.

**The browser's format.** The native input gets its `value`, `min` and `max`
as `Y-m-d\TH:i` (`2026-07-08T11:30`); `value()` stays in `dateFormat`.

## Rendering

The widget is `input`, `type="datetime-local"` (the widget type is forced
to `datetimelocal`), theme class key `input.datetime-local` (falls back to
`input`).

**Picker** (theme `nata`, `step` 15, `minTime` 08:00, `maxTime` 18:00,
`disabledPast`; the list of times is shortened):

```html
<input id="f-starts_at" name="f[starts_at]" type="datetime-local" class="… form-datetimepicker"
       autocomplete="off" step="900" aria-describedby="f-starts_at-error"
       data-autoclose="true" data-format="Y-m-d H:i" data-font-awesome="true"
       data-allow-times="[&quot;8:00&quot;,&quot;8:15&quot;,…,&quot;18:00&quot;]"
       data-min-date="2026-12-08" data-min-time="08:00" data-max-time="18:01">
```

**Native** (`'datePicker' => false`, `step` 15, `disabledPast`):

```html
<input id="f-starts_nat" name="f[starts_nat]" type="datetime-local" class="…"
       min="2026-12-08T00:00" step="900" aria-describedby="f-starts_nat-error">
```

The full field (label, error container) is as for [date](date.md#rendering).

## Client side

The same script as [date](date.md#client-side). With a format that has both
date and time letters, flatpickr shows the calendar and the time; 24 hours
when the format has `H`. It replaces a `T` in the value by a space before
starting. It reads only `data-format`, `data-min-date` and `data-max-date`:
`data-min-time`, `data-max-time`, `data-allow-times` and `step` do not limit
the picker. On phones and tablets flatpickr is not started and the field is
the browser's `datetime-local`.

## Tips

- **Keep `dateFormat` at `Y-m-d H:i`** (or another with a `Y-m-d` date
  part, `Y-m-d H:i:s`). The posted text is checked against `dateFormat`, and
  a date part with `/` is never accepted, even when it is exactly
  `dateFormat` (`d/m/Y H:i` refuses `08/12/2026 14:30`); the native input
  always posts `Y-m-d\TH:i`, which a `d-m-Y` or `d.m.Y` format refuses. To
  show dates the local way, use the native input, which the browser
  displays in the user's locale whatever the value's format.
- **Check the bounds yourself.** Nothing is validated but the format. For
  "not in the past" add a rule:

  ```php
  $this->add([
      'name' => 'starts_at',
      'element' => 'datetime',
      'timezone' => 'Europe/Lisbon',
      'disabledPast' => true,
      'validation' => function ($element) {
          $value = $element->data()->request();
          if ($value instanceof \Nata\I18n\Time && $value->timestamp() < time()) {
              $element->error(__('Must be in the future.'));
          }
      },
  ]);
  ```

  (A `validation` callback runs before the type's checks; see
  [Custom validation](../elements.md#custom-validation) for its contract.)
- **`maxDate` is a moment**: `'maxDate' => '2026-12-31'` is
  `2026-12-31T00:00` for the native input, so the last day cannot be
  chosen past midnight; write `'2026-12-31 23:59'`.
- **Timezones.** Give every datetime field the user's `timezone`: the value
  is read and shown in it, and a string from the database is taken as UTC.
  Without it, the app's default timezone is used for reading and UTC for
  showing a string.
- **`data-max-time` is one minute after `maxTime`** (`18:00` gives `18:01`),
  and the picker does not read it; times of day are not enforced anywhere.
