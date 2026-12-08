# Timezone (`'element' => 'timezone'`)

Class `Nata\Form\Element\Timezone`, extends [`Select`](select.md). A select
of every timezone PHP knows (`DateTimeZone::listIdentifiers()`, about 420),
labelled with their current offset and sorted by it. The user picks one, the
identifier is posted (`Europe/Lisbon`), and the model gets that string. Use it
for a user's or an event's timezone, and pass the value as the `timezone`
of [date](date.md) and [datetime](datetime.md) fields.

## Example

```php
$this->add([
    'name' => 'timezone',
    'element' => 'timezone',
    'label' => __('Timezone'),
    'required' => true,
]);
```

```smarty
{Form->field name='timezone'}
```

## Options

No option of its own; the options are built in. What it changes from
[Select](select.md):

| Option | Type | Default | Effect |
|---|---|---|---|
| `options` | | every timezone | Loaded by the element before the configuration is read; giving `options` is not the way to shorten the list (use a `select` with your own list). |
| `placeholder` | string | `__(' -- Select timezone -- ')` | The first, empty option. |
| default value | | the app's timezone | With no value from the model, the server's default timezone (`date_default_timezone_get()`, e.g. `UTC`) is selected, not the placeholder. |

The common options are on [the elements page](../elements.md#common-options).

## Validation

As [Select](select.md#validation): the value must be one of the options
(`Choose one of the options.`), and `required` refuses the placeholder. An
identifier PHP does not know (`Mars/Base`) is refused.

## Value

The identifier as a string (`'Europe/Lisbon'`), both ways; no parse or
format.

## Rendering

A `<select>` (theme class key `select`). Each option's label is
`(GMT <offset>:00) <identifier>`, with the offset of the moment the form is
built (summer time included). Theme `nata`, model value `Europe/Lisbon`,
options shortened:

```html
<select id="f-tz" name="f[tz]" class="…" aria-describedby="f-tz-error">
  <option value=" "> -- Select timezone -- </option>
  <option value="Pacific/Midway">(GMT -011:00) Pacific/Midway</option>
  …
  <option value="Europe/Lisbon" selected>(GMT 00:00) Europe/Lisbon</option>
  …
  <option value="Asia/Kathmandu">(GMT +05.75:00) Asia/Kathmandu</option>
  <option value="Asia/Kolkata">(GMT +05.5:00) Asia/Kolkata</option>
  …
  <option value="Pacific/Kiritimati">(GMT +014:00) Pacific/Kiritimati</option>
</select>
```

## Client side

None of its own: a plain select. `widget`, `class` and the other render
options of [Select](select.md) apply (a searchable select, for 420
options, is a good fit).

## Tips

- **The labels are rough**: offsets of two digits get an extra `0`
  (`-011:00`, `+014:00`), half and quarter hours are written as decimals
  (`+05.5:00` for India, `+05.75:00` for Nepal), and within the same whole
  hour the order of fractional offsets can be wrong (Kathmandu before
  Kolkata). If the labels matter, build your own `select` from
  `DateTimeZone::listIdentifiers()`.
- **A required field is never empty on a new record**: the server's
  timezone is preselected, also with `'default' => ''` or an empty model
  value, so the form is posted with it unless the user picks the
  placeholder (then: `This field is required!`). To make the user choose,
  use a `select` of your own.
- **Offsets move with daylight saving time**: `Europe/Lisbon` is labelled
  `00:00` in winter and `+01:00` in summer, and the order changes with it.
- Use the value with the date elements: `'timezone' => $user->timezone` on a
  `datetime` reads and shows the time in the user's timezone.
