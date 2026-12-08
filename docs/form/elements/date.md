# Date (`'element' => 'date'`)

Class `Nata\Form\Element\Date`, extends [`BaseTime`](baseTime.md). A calendar
date, without time. The user picks it in the JavaScript picker (flatpickr) or
in the browser's own `<input type="date">`; the server reads what is posted
(a date of the user's locale, `08/12/2026`, or the browser's `2026-12-08`),
checks it and its bounds, and the model gets a **string in `dateFormat`**
(`'2026-12-08'` by default).

## Example

```php
// src/Form/Booking.php
namespace App\Form;

use Nata\Form\Form;

class Booking extends Form {

    public function initialize() {
        $this->add([
            'name' => 'day',
            'element' => 'date',
            'label' => __('Day'),
            'minDate' => 'today',
            'maxDate' => '+6 months',
            'required' => true,
        ]);
    }

}
```

```smarty
{Form->field name='day'}
{Form->field name='day' class='max-w-xs'}   {* classes added to the theme's *}
{Form->control name='day'}                  {* the <input> only *}
```

## Options

The date options (`dateFormat`, `timezone`, `datePicker`, `minDate`,
`maxDate`, `min`, `max`, `disabledPast`, `disabledFuture`, `regex`) are
[BaseTime's](baseTime.md#options); the common ones are on
[the elements page](../elements.md#common-options). What `date` changes or
uses differently:

| Option | Type | Default | Effect |
|---|---|---|---|
| `dateFormat` | string | `'Y-m-d'` | The format of `value()` and of the model. Must be one `Nata\Utility\Validation::date()` knows once its separators (`-`, `/`, `.`, space) are taken out: `Y-m-d`, `y-m-d`, `d/m/Y`, `d-m-Y`, `d.m.Y`, `d/m/y`, `m/d/y`, `d M Y` (`08 Dec 2026`). A format it does not know (`j/n/Y`) refuses every date, with a PHP warning. |
| `minDate`, `maxDate` | string\|`Time` | `null` | The only bounds the server checks (see Validation). In the markup: `data-min-date`/`data-max-date` in `dateFormat` (picker), `min`/`max` in `Y-m-d` (native). |
| `regex` | string | `null` | Replaces the check of `dateFormat` by this expression, and turns off the localized reading: the value is taken as typed. It must still be a date `new Time()` reads, or the field is refused. |
| `timezone` | string | `null` | The timezone in which the posted date and the bounds are read (`'today'` is today there). The value is a date only: it is not converted. |
| `step`, `minTime`, `maxTime` | | | Not used by `date`. |

## Validation

In order (the generic rules are in [Validation](../elements.md#validation)):

1. empty: the required message when `required`, else valid;
2. an array posted to the field: `Invalid value.`;
3. the value must be a date of `dateFormat` (`Validation::date()`, or
   `regex`) and a real day (`2026-02-30` is refused):
   `Must be a valid date in format %s.` (`%s` is `dateFormat`);
4. `maxDate`: `Date must be until %s.`;
5. `minDate`: `Date must be from %s.` (`%s` in `Y-m-d`, whatever
   `dateFormat` is).

`min`, `max`, `disabledPast` and `disabledFuture` are **not** checked by the
server.

Real output, `dateFormat` `d/m/Y`, `minDate` `2026-01-01`, `maxDate`
`2026-12-31`:

| Posted | Error |
|---|---|
| `08/12/2027` | `Date must be until 2026-12-31.` |
| `2025-05-01` | `Date must be from 2026-01-01.` |
| `2026-02-30` (format `Y-m-d`) | `Must be a valid date in format Y-m-d.` |

Constraint attributes sent to the browser: `required`, and with the native
input `min` and `max` (`Y-m-d`). The picker gets its bounds as `data-*`
instead. A theme can leave `min`/`max` out (`'constraints' => ['min' =>
false]`).

## Value

**Parse (UI → model).** A value already in `dateFormat` is kept as is.
Another is read by `Nata\I18n\Time\LocalizedDateParser` in the user's locale
(`I18n::locale()`) and `timezone`, and rewritten in `dateFormat`: with
`dateFormat` `d/m/Y`, `2026-12-08` (the browser's input) becomes
`08/12/2026`; with `Y-m-d`, `08/12/2026` becomes `2026-12-08` in `pt` and
`2026-08-12` in `en` (month first). A value it cannot read is left for the
validation to refuse. With `regex` there is no parse.

**Model.** A string in `dateFormat`. For a `DATE` column keep the default
`Y-m-d`, or convert in a `parse` callback.

**Format (model → UI).** A string already in `dateFormat` is shown as is;
another string (`'2026-12-08 23:30:00'`) or a `Time` is read (a string as UTC)
and shown in `dateFormat`, without a timezone conversion.

**The browser's format.** With the native input the `value`, `min` and `max`
are `Y-m-d`, whatever `dateFormat` is; `value()` stays in `dateFormat`. A
refused value is written back as typed.

| | Picker | Native |
|---|---|---|
| model `2026-12-08`, `dateFormat` `d/m/Y` | `value="08/12/2026"` | `value="2026-12-08"` |
| posted | `08/12/2026` (what the picker wrote) | `2026-12-08` |
| model gets | `08/12/2026` | `08/12/2026` |

## Rendering

The widget is `input`, `type="date"`, theme class key `input.date` (falls
back to `input`).

**Picker** (the default; theme `nata`, `dateFormat` `d/m/Y`, `minDate`
`2026-01-01`, `maxDate` `2026-12-31`):

```html
<div class="form-group f-birthday …">
  <div class="nata-field-head …"><label for="f-birthday" class="…">Birthday</label></div>
  <input id="f-birthday" name="f[birthday]" type="date" class="… form-datetimepicker"
         autocomplete="off" aria-describedby="f-birthday-error"
         data-autoclose="true" data-format="d/m/Y" data-font-awesome="true"
         data-min-date="01/01/2026" data-max-date="31/12/2026">
  <div id="f-birthday-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

The `form-datetimepicker` class is the hook of the script; flatpickr turns
the input into a `type="text"` when it starts.

**Native** (`'datePicker' => false`, or a theme with `'datePicker' =>
false`; same options plus `required`):

```html
<input id="f-day2" name="f[day2]" type="date" class="…" required
       min="2026-01-01" max="2026-12-31" aria-describedby="f-day2-error">
```

No `form-datetimepicker`, no `data-*`, no `autocomplete="off"`.

## Client side

`frontend/src/js/form/components/datetime.js`, started by `nata.form.js`
(`components.init()`, run again for new group rows):

- It loads `flatpickr.min.js` and `flatpickr.min.css` on first use, from
  `/nata/vendor/flatpickr/` under `<html data-base-url>`, and the locale
  `/nata/vendor/flatpickr/l10n/<lang>.js`, where `<lang>` is the first part
  of `<html lang>` (`pt-PT` → `pt`; 60 locales ship in
  `frontend/dist/vendor/flatpickr/l10n/`; a missing one falls back to English
  silently).
- On every `input.form-datetimepicker:not(.set)`: `dateFormat` from
  `data-format` (flatpickr's tokens, the same as PHP's `date()` for `d`,
  `j`, `m`, `n`, `y`, `Y`, `H`, `i`, `D`, `l`, `M`, `F`; not for 12-hour
  times),
  time and calendar turned on from the format's letters, 24 hours when it
  has `H`, `allowInput` (the user can type), `minDate` from `data-min-date`
  (else `1900-01-01`) and `maxDate` from `data-max-date`, read again each
  time it opens. The calendar is put in the `<dialog>` that holds the field,
  if any.
- A bound that starts with `#` or `.` is a selector: the bound is the value
  of that field when the picker opens (an end date after the start date).
- A pick fires a bubbling `change` on the input (form change detection, live
  validation, `showWhen`). The input gets the class `set` and
  `input._flatpickr`; `document` gets `nata:form:datetime:init` when a batch
  is ready.
- A click on the element just before the input opens the picker: a
  `prependButton` works as a calendar button.
- **Phones and tablets** (a mobile user agent with native date support): the
  script does not start flatpickr at all; the field stays the browser's
  `type="date"`, and a value of `d/m/Y` or `d-m-Y` is rewritten as
  `Y-m-d` so the browser shows it.

`data-autoclose`, `data-font-awesome` and `data-allow-times` are written by
the PHP but not read by the script.

## Tips

- **With the picker, keep a `dateFormat` the browser reads (`Y-m-d`), or
  use the native input.** The picker field is printed as `type="date"`, and
  a desktop browser refuses a `value` that is not `Y-m-d`: in Chrome a model
  value of `d/m/Y` is lost before flatpickr starts, so an existing date shows
  an empty field. `'datePicker' => false` has no such problem: the value is
  written as `Y-m-d` and posted back as `Y-m-d`, while the app keeps
  `d/m/Y`.
- **`min` is not `minDate`.** Only `minDate`/`maxDate` are checked by the
  server; `min`/`max`, `disabledPast` and `disabledFuture` only constrain
  the picker or the browser.
- **An end date after a start date**: a selector in `min` drives the picker,
  and the server check is yours:

  ```php
  $this->add(['name' => 'start', 'element' => 'date', 'label' => __('From')]);
  $this->add([
      'name' => 'end',
      'element' => 'date',
      'label' => __('Until'),
      'min' => '#booking-start',   // the start field's id: <form id>-<name>
  ]);
  ```

  Then compare the two in the form's `afterValidation()`: set the error on
  `end` and `$event->data('valid', false)`
  ([rules across fields](../form.md#rules-across-fields-aftervalidation)). Do not put
  the selector in `minDate`: the server reads `minDate` as a date and a
  selector there throws on submit. With the native input the selector is
  written as is into `min`, which the browser ignores.
- **`'maxDate' => 'today'`** for a birthday, **`'minDate' => 'today'`** for
  a booking: relative dates are read when the form is built, in `timezone`.
- **Timezones**: east of UTC the error message of `minDate`/`maxDate` shows
  the day before (the bound is converted to UTC for the message; the check
  itself is right). `disabledPast` takes the start of today in UTC, so west
  of UTC the picker also allows yesterday.
- **Without JavaScript** the picker field is still the browser's date input;
  the same `dateFormat` advice applies.
- A field that must not use the picker in a theme that has it:
  `'datePicker' => false` on the element; the other way round,
  `'datePicker' => true`.
