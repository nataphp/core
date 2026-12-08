# Datetimelocal (`'element' => 'datetimelocal'`)

Class `Nata\Form\Element\Datetimelocal`, extends [`Datetime`](datetime.md).
The same element as `datetime`, under the name of the HTML type
(`datetime-local`): the class adds nothing. Both render
`<input type="datetime-local">` (or the picker), are posted and validated the
same way, and give the model a `Nata\I18n\Time` in the element's `timezone`.
Everything is on the [datetime page](datetime.md).

## Example

```php
$this->add([
    'name' => 'delivered_at',
    'element' => 'datetimelocal',
    'label' => __('Delivered at'),
    'timezone' => 'Europe/Lisbon',
    'datePicker' => false,
]);
```

```smarty
{Form->field name='delivered_at'}
```

## Options

None of its own: [datetime's](datetime.md#options).

## Validation

As [datetime](datetime.md#validation).

## Value

As [datetime](datetime.md#value).

## Rendering

As [datetime](datetime.md#rendering); the widget type is `datetimelocal` for
both, so a theme's `widget/datetimelocal.tpl` or class key
`input.datetime-local` applies to both. Native, the field above is:

```html
<input id="f-delivered_at" name="f[delivered_at]" type="datetime-local" class="…"
       aria-describedby="f-delivered_at-error">
```

## Client side

As [datetime](datetime.md#client-side).

## Tips

- Write the key as one word, `datetimelocal`. `datetime_local` is turned
  into the class name `DatetimeLocal`, which only a case-insensitive file
  system (Windows) finds; on Linux nothing is found and the field silently
  becomes a plain `Nata\Form\Element`, without date rules or picker.
  `datetimeLocal` gives the same class name.
- Prefer `datetime` in new code: it is the same, and its key is the one the
  rest of the docs use.
