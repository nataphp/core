# BaseTime (`'element' => 'baseTime'`)

Class `Nata\Form\Element\BaseTime`, extends [`Input`](input.md). It is the
base class of the date and time elements: [`date`](date.md),
[`datetime`](datetime.md) (and [`datetimelocal`](datetimelocal.md)) and
[`time`](time.md). It holds every option they share (the date format, the
timezone, the bounds, the step, the choice between the JavaScript picker and
the browser's own input) and the code that turns them into attributes. It
does not validate, parse or format anything itself, and it has no picker
markup: those belong to each child. You never use it as a field
(`'element' => 'baseTime'`, or `'base_time'`, resolves to it but gives a
plain `type="text"` input with no rule); you read this page for the options
of its children, or extend it for an element of your own.

[`month`](month.md) and [`week`](week.md) do **not** extend it: they are plain
`Input`s, without these options.

## Example

The options are given on a child element:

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
            'dateFormat' => 'd/m/Y',      // the app's format (value(), the model)
            'minDate' => 'today',         // bounds: picker, native input, validation
            'maxDate' => '+6 months',
            'required' => true,
        ]);
        $this->add([
            'name' => 'starts_at',
            'element' => 'datetime',
            'label' => __('Starts at'),
            'timezone' => 'Europe/Lisbon', // the user's timezone
            'step' => 15,                  // minutes
            'datePicker' => false,         // the browser's own input
        ]);
    }

}
```

```smarty
{Form->open form='Booking'}
{Form->field name='day'}
{Form->field name='starts_at'}
{Form->buttons}
{Form->close}
```

## Options

Every option below is read by `BaseTime::initialize()`; the table says which
children use it. For the options every element has (label, required, attrs,
parse, format…), see [the common options](../elements.md#common-options).

| Option | Type | Default | Effect |
|---|---|---|---|
| `dateFormat` | string | `'Y-m-d H:i'` (`date`: `'Y-m-d'`, `time`: `'H:i'`) | PHP `date()` format of the app's value: what `value()` returns, what the model gets (`date`), what the picker shows and reads (`data-format`). Not the format of the browser's input, which is fixed (see Value). Method `dateFormat()`. |
| `timezone` | string\|null | `null` (the app's timezone) | The user's timezone: a submitted date and time is read in it, a `datetime` is shown in it, and `minDate`/`maxDate`/`disabledPast` are computed in it. Method `timezone()`. |
| `datePicker` | bool\|null | `null` (the theme's `datePicker`, `true` in `nata` and `daisyui`) | `true`: the JavaScript picker (flatpickr). `false`: the browser's own `<input type="date|datetime-local|time">`. Wins over the theme. Methods `datePicker()` and `native()` (true when the field is rendered as the browser's input). |
| `step` | int | `null` | Step of `time` and `datetime`, written as the `step` attribute **in seconds**. A number up to 30 is read as **minutes** (`15` → `step="900"`); above 30 as seconds (`60` → one minute, `45` → 45 seconds). Also builds the list of allowed times (`data-allow-times`). Method `step()`. |
| `minDate`, `maxDate` | string\|`Nata\I18n\Time` | `null` | The first and last date: anything `new Time()` reads (`'2026-01-01'`, `'today'`, `'+6 months'`) or a `Time`. Sent to the picker (`data-min-date`, `data-max-date`) and the native input (`min`, `max`); **validated on the server by `date` only**. Methods `minDate()`, `maxDate()`. |
| `min`, `max` | string\|`Nata\I18n\Time` | `null` | Used for the picker's and native input's bounds when there is no `minDate`/`maxDate`; `time` uses them as its `min`/`max` when there is no `minTime`/`maxTime`. **Never validated on the server.** A CSS selector (`'#booking-start'`) makes the picker read the bound from another field (see Client side). No method. |
| `minTime`, `maxTime` | string (`'H:i'`)\|`Nata\I18n\Time` | `null` | First and last time of the day: `time`'s `min`/`max` (native), `datetime`'s `data-min-time`/`data-max-time` (picker), and the hours of `data-allow-times`. Not validated on the server. Methods `minTime()`, `maxTime()`. |
| `disabledPast` | bool | `null` | The lower bound is today (start of the day). Overrides `minDate`/`min` in the markup. Not validated on the server. |
| `disabledFuture` | bool | `null` | The upper bound is now. Overrides `maxDate`/`max` in the markup. Not validated on the server. |
| `regex` | string | `null` | `date` only: a regular expression that replaces the check of `dateFormat`; the localized reading of the input is then skipped (the value is taken as typed). |

### What each bound becomes

The lower bound in the markup is, in this order: a selector in `min`, a
selector in `minDate`, then today with `disabledPast`, else `minDate`, else
`min`. The upper bound is the same with `max`, `maxDate` and
`disabledFuture` (now).

| Child | Picker (`data-*`) | Native (`min`/`max`) | Server |
|---|---|---|---|
| `date` | `data-min-date`/`data-max-date` in `dateFormat` | `Y-m-d` | `minDate`, `maxDate` |
| `datetime` | `data-min-date`/`data-max-date` in `Y-m-d`; `data-min-time`/`data-max-time` | `Y-m-d\TH:i` | none |
| `time` | `min`/`max` as given (`min`, `max` only) | `minTime ?? min`, `maxTime ?? max`, as `H:i` | none |

## Validation

None here: each child has its own `_validate()` ([date](date.md#validation),
[datetime](datetime.md#validation), [time](time.md#validation)). The only
server-side bounds are `minDate` and `maxDate`, on `date`.

## Value

`BaseTime` gives its children:

- **`dateFormat`**, the app's format, which the children use to parse and
  format.
- **The browser's format** (`HTML_FORMAT`): `Y-m-d` for `date`, `Y-m-d\TH:i`
  for `datetime`, `H:i` for `time`. When the field is rendered as the
  browser's input (`native()`), `getValueOutput()` writes the value in this
  format, whatever `dateFormat` is: a value of the model, or a valid submitted
  one, is read with `dateFormat` (or as a `Time`/`DateTime`) and rewritten; a
  value that is not a date (typed and refused) is written as is. `value()`
  stays in `dateFormat`, for the app.
- **`_formatDate($value, $format, $timezone)`**: a string is read as UTC,
  converted to `$timezone` when given, and formatted; a value that is not a
  date comes back as typed. `datetime` uses it to show the model's value in
  the element's `timezone`.

## Rendering

`BaseTime` has no `beforeRender()`: the markup is each child's. It decides
between the two renderings with `native()`: the element's `datePicker` when
set, else the theme of the render (`Theme::datePicker()`, `'datePicker' =>
false` in `Form.themes.<name>`).

```php
// config/bootstrap.inc.php: every date, datetime and time field of the app
// as the browser's own input
Configure::write('Form.themes.nata.datePicker', false);
```

## Client side

The picker is `frontend/src/js/form/components/datetime.js`; see
[date](date.md#client-side) for the details, which apply to all three
children.

## Tips

- **A bound is not a rule.** Only `minDate` and `maxDate` of a `date` are
  checked by the server. `min`, `max`, `minTime`, `maxTime`, `disabledPast`
  and `disabledFuture` only constrain the picker or the browser, so a request
  made by hand gets through: check them in a `validation` callback or in the
  form's `afterValidation()` when they matter.
- **`step` changes unit at 30.** `'step' => 45` is 45 seconds, not 45
  minutes; write `'step' => 2700` for 45 minutes (`60` is one minute).
- **An element of your own:** extend a child, not `BaseTime`, unless you
  write the markup yourself. An app class `App\Form\Element\<Name>` is found
  by `'element' => '<name>'` before the core's:

  ```php
  // src/Form/Element/Birthday.php
  namespace App\Form\Element;

  use Nata\Form\Element\Date;

  class Birthday extends Date {

      public function initialize($config) {
          $config += ['dateFormat' => 'd/m/Y', 'maxDate' => 'today'];
          parent::initialize($config);
          $this->widgetType('date'); // else the input is type="text"
      }

  }
  ```

  `'element' => 'birthday'` then gives a date with those defaults. The
  `<input>`'s `type` comes from the widget type, which is the element's key
  (`birthday`) unless set: without `widgetType('date')` the field is a
  `type="text"`.
