# Hidden (`'element' => 'hidden'`)

Class `Nata\Form\Element\Hidden`, extends [`Input`](input.md). A value sent
with the form but not shown: `<input type="hidden">`. It posts one string
(or, with `multiple`, one input per value, `name[]`) and the model gets it.
It is only its control: no label, description, tooltip or error box.

## Example

```php
public function initialize() {
    // Where to go after saving, posted back with the form
    $this->add([
        'name' => 'return_to',
        'element' => 'hidden',
        'value' => '/orders',
    ]);

    // Ids chosen by a script, one input per value
    $this->add([
        'name' => 'tag_ids',
        'element' => 'hidden',
        'multiple' => true,
    ]);
}
```

```smarty
{Form->open form='Orders'}
    {Form->fields}
    {* hidden fields not rendered yet come out here *}
{Form->close}
```

You rarely render a hidden field yourself: `{Form->close}` writes every
hidden field of the form (and of its fieldsets) not yet rendered in that
opening. `{Form->field name='return_to'}` or `{Form->control name='return_to'}`
render it in a given place.

## Options

The options of [Input](input.md#options) that matter here:

| Option | Type | Default | Effect |
|---|---|---|---|
| `multiple` | bool | `false` | One `<input type="hidden" name="f[x][]">` per value of the array; an empty value gives one empty input (so the key is posted). The model gets an array. |
| `value` | mixed | `null` | The default (common option). An array value of a single hidden is written as JSON. |

Hidden changes from Input: it never has a field layout (`layout` is ignored),
the `value` attribute is the raw value (not cut to `maxLength`), and the
widget drops `required`, `placeholder`, `maxlength`, `minlength`, `pattern`,
`readonly`, `aria-describedby`, `aria-invalid` and `aria-labelledby`. Addons,
`label`, `description` and `tooltip` have no effect.

## Validation

Every common rule still runs on the server (`required`, lengths, `match`,
`validation`), but the error has nowhere to show on the page: there is no
error box. With an AJAX form the error is in the JSON answer; with a native
POST the user sees the form refused without a message. Check hidden values
in the controller, or show the error elsewhere (`{Form->error name='x'}`
gives the error box of any field).

## Value

- Posted → model: the string, or the array with `multiple`. No parse or
  format of its own.
- Model → field: the stored value; an array in a single hidden is
  JSON-encoded (`value="[&quot;a&quot;,&quot;b&quot;]"`), each value of a
  `multiple` hidden that is itself an array too.
- The value is escaped once (`Tom &amp; Jerry`).
- `'readOnly' => true`: the posted value is ignored; the model keeps its value,
  or gets the element's `value` when it has none.

## Rendering

Widget `hidden`, no theme class.

```html
<input id="f-return_to" name="f[return_to]" type="hidden" value="/orders">
```

`multiple`, value `['3', '4']`:

```html
<input id="f-tag_ids-0" name="f[tag_ids][]" type="hidden" value="3"><input id="f-tag_ids-1" name="f[tag_ids][]" type="hidden" value="4">
```

Any other element can be rendered as hidden with `'widget' => 'hidden'` (or
the render option `widget='hidden'`); it is then also written by
`{Form->close}` when not rendered before.

## Client side

No script of its own. Scripts that fill a hidden field (an autocomplete, a
map picker) find it by its id `f-<name>`. `data-*` attributes in `attrs` are
kept.

## Tips

- **Never trust a hidden value**: the user can change it. A record id, a
  price or an owner comes from the server, not from the form. For a value
  that must reach the model unchanged, use `'readOnly' => true` with
  `'value' => …`: the posted value is ignored and the default is used.
- **Ids of a list built in JavaScript**: `multiple` and add inputs named
  `f[tag_ids][]` in the script. Empty values are posted too: filter them with
  `'parse' => fn ($v) => is_array($v) ? array_values(array_filter($v, 'strlen')) : $v`.
  A list emptied by the user posts only `['']`, which counts as empty: the
  parse is not called and the model gets `['']` (not `[]`). Clean that case in
  the controller or the entity.
- The CSRF token is not a hidden element of yours: `{Form->close}` adds
  `_csrfToken` itself.
