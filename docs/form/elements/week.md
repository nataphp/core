# Week (`'element' => 'week'`)

Class `Nata\Form\Element\Week`, extends [`Input`](input.md) (not
[`BaseTime`](baseTime.md): no date options, no picker). An ISO 8601 week (a
timesheet, a weekly menu). It is always the browser's own
`<input type="week">`, which posts `YYYY-Www` (`2026-W49`); the server checks
the week exists and the model gets **the posted text**.

## Example

```php
$this->add([
    'name' => 'week',
    'element' => 'week',
    'label' => __('Week'),
    'required' => true,
]);
```

```smarty
{Form->field name='week'}
```

## Options

None of its own. The common options are on
[the elements page](../elements.md#common-options) and Input's on
[its page](input.md). Bounds the browser knows (`min="2026-W01"`,
`max`, `step`) can be given in `attrs`; the server does not check them.

## Validation

1. empty: the required message when `required`, else valid;
2. an array: `Invalid value.`;
3. `YYYY-Www`, week 01 to the year's last ISO week (52, or 53 in the years
   that have one): `Must be a valid week (e.g. 2026-W49).`

| Posted | Error |
|---|---|
| `2026-W49` | none |
| `2026-W53` | none (2026 has 53 weeks) |
| `2025-W53` | `Must be a valid week (e.g. 2026-W49).` |
| `2026-W00`, `2026-49` | `Must be a valid week (e.g. 2026-W49).` |

The common `match` and length rules, when given, are checked after it.

## Value

No parse and no format: the model gets `2026-W49`, and the model's value is
written in `value="…"` as is.

A `parse` to a date (the Monday of the week) does not work here: the
validation checks what `parse` returns, and `2026-12-07` is no week. Keep
the week in the model and compute the date where you need it:

```php
[$year, $number] = explode('-W', '2026-W49');
$monday = (new \DateTime())->setISODate((int)$year, (int)$number); // 2026-11-30
```

## Rendering

The widget is `input`, `type="week"`, theme class key `input.week` (falls back
to `input`). Theme `nata`:

```html
<div class="form-group f-wk …">
  <div class="nata-field-head …"><label for="f-wk" class="…">Week</label></div>
  <input id="f-wk" name="f[wk]" type="week" class="…" aria-describedby="f-wk-error">
  <div id="f-wk-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

## Client side

No script: the browser's week input. Where it has none (Firefox and Safari
on the desktop), the field is a text box and the user types `2026-W49`: give
a placeholder (`'placeholder' => '2026-W49'`) or a description.

## Tips

- **ISO weeks belong to ISO years**: 29 December 2025 is in `2026-W01`.
  Format with `o` (ISO year), not `Y`: `'o-\WW'`.
- The browser shows the week in the user's language; what it posts is
  always `YYYY-Www`.
