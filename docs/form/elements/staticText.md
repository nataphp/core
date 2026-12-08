# StaticText (`'element' => 'staticText'`)

Class `Nata\Form\Element\StaticText`, extends `Nata\Form\Element` (see
[common options](../elements.md#common-options)). Text shown in the form
like a field, with its label, description and tooltip, but not editable and
not sent: a `<p>` instead of a control. It is always read-only, so a posted
value is ignored and the element is always valid. What it shows is its
value: the model's property of the same name, or the `value` option. `'element'
=> 'static_text'` loads the same class.

## Example

```php
public function initialize() {
    // A property of the record, shown, never edited
    $this->add([
        'name' => 'created',
        'element' => 'staticText',
        'label' => __('Created'),
        'format' => fn ($value) => $value ? date('d/m/Y H:i', strtotime((string)$value)) : $value,
    ]);

    // A fixed text: set it with text(), see Tips
    $this->add([
        'name' => 'plan_note',
        'element' => 'staticText',
        'label' => __('Plan'),
    ]);
    $this->elements()->get('plan_note')->text(__('Free plan, up to 3 users.'));
}
```

```smarty
{Form->field name='created'}
{Form->field name='plan_note' description='Upgrade any time.'}
```

## Options

| Option | Type | Default | Effect |
|---|---|---|---|
| `value` | mixed | `null` | The text when the model has none (the common default). See Tips: it is also written to the model. |
| `format` | callable | `null` | Common option: turns the model value into the text shown (a date, an amount, a status name). |
| `text` | string | `null` | **Ignored** in 3.0 (stored, never shown). Use `value` or `->text()`. |

StaticText changes from `Element`: `readOnly` is always `true`, `required`
always `false`. Its `initialize()` does not call the parent's, so options the
renderer reads from the configuration, such as `allowHtml`, have no effect.
`label`, `description`, `tooltip`, `attrs`, `layout`, `showWhen`/`hideWhen`
work as usual.

## Validation

None: a read-only element is valid and its posted value is never used.

## Value

- Shown: the model's value, formatted (`format`), or the default `value`;
  `->text('…')` (alias of `->value('…')`) sets the shown text directly.
- Escaped: HTML in the value is shown as text (`&lt;b&gt;`), with or without
  `allowHtml`. An array value shows nothing.
- To the model: never the posted value. But when the model has no value for
  this name and the element has a `value`, that default is written to the
  model on a valid submit (as for every read-only element).

## Rendering

Widget `static_text` (alias `static`), theme class `static`. It is not a form
control, so the label is a `<span id="<id>-label">` and the `<p>` has
`aria-labelledby`; `name`, `value`, `type`, `required`, `placeholder`,
`disabled`, `readonly` and `aria-invalid` are dropped.

```html
<div class="form-group f-plan_note w-full mb-5">
  <div class="nata-field-head mb-1.5"><span id="f-plan_note-label" class="…">Plan</span></div>
  <p id="f-plan_note" class="text-sm text-gray-900" aria-labelledby="f-plan_note-label" aria-describedby="f-plan_note-error">Free plan, up to 3 users.</p>
  <div id="f-plan_note-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

In `daisyui` the `<p>` is `class="text-base-content"`.

Any element can be shown this way for one render:
`{Form->field name='email' widget='static'}` shows the email as text. The
element must then be `'readOnly' => true` (or disabled): a field that is not
posted counts as submitted empty, and the model's email would be set to `null`.

## Client side

None.

## Tips

- **`value` on a name the model has**: a `staticText` named like a column
  with `'value' => …` writes that text into an empty property on save. Use
  `->text()` for fixed texts, or a name that is not a property you save.
- **HTML content** (a link, bold text): the static widget always escapes. Use
  a theme widget (`templates/Form/<theme>/widget/<name>.tpl`, see
  [src/Form/README.md](../../../src/Form/README.md#5-widgets)) or write the
  HTML in the template between fields.
- **Show/edit by permission**: the same name as `text` for editors and
  `staticText` for the others, chosen in `initialize()`; or keep one element
  and render it with `widget='static'` plus `'readOnly' => true` for the
  others.
- **Objects as model values**: a value that is an object without
  `__toString()` (a plain `\DateTime`) makes the submit fail with a
  `TypeError` (`Element::isEmpty()` passes it to `Validation::notEmpty()`).
  NataPHP's `Nata\I18n\Time` is a string-able object and works.
