# Country (`'element' => 'country'`)

Class `Nata\Form\Element\Country`, extends [`Select`](select.md). A select
filled with a built-in list of about 240 countries (English names, ISO 3166
alpha-2 codes), with the placeholder ` -- Select Country -- `. It posts one
value and the model gets it as a string; what that value is depends on
`countryCodeValue` and on `OptionRegistry::valueAsKey()`, see the known issue
below.

> **Known issue: the values are wrong in most setups.** The list is loaded with
> `OptionRegistry::loadAll()`, so it follows the global `valueAsKey` switch
> (see [Giving the options](select.md#keys-and-values-optionregistryvalueaskey)),
> and only one combination is right:
>
> | | `valueAsKey(true)` (apps) | `valueAsKey(false)` (core default) |
> |---|---|---|
> | default | `<option value="173">Portugal</option>`: posts an index | `<option value="Portugal">173</option>`: shows an index |
> | `'countryCodeValue' => true` | `<option value="Portugal">PT</option>`: shows codes, posts names | `<option value="PT">Portugal</option>`: **correct** |
>
> Until it is fixed, prefer a [select](select.md) with your own list (see
> Tips), or use `countryCodeValue` in an app that keeps `valueAsKey(false)`.

## Example

```php
// correct only with OptionRegistry::valueAsKey(false), see above
$this->add([
    'name' => 'country',
    'element' => 'country',
    'label' => __('Country'),
    'required' => true,
    'countryCodeValue' => true,
    'value' => 'PT',
]);
```

```smarty
{Form->field name='country'}
```

## Options

Everything of [Select](select.md#options) and the
[common options](../elements.md#common-options), plus:

| Option | Type | Default | Effect |
|---|---|---|---|
| `countryCodeValue` | bool | `false` | `true`: load the list as name => ISO code (meant to post `PT`); `false`: load the names only (meant to post the name). See the known issue for what each really gives. |
| `placeholder` | string | `__(' -- Select Country -- ')` | changed default (with the spaces); give your own text to replace it |

The list is loaded when the element is built; `'options'` given in the config
come first, before the countries (e.g. `['@valueAsKey' => true, 'XX' => __('Other')]`). `'multiple' => true` and
`'enableChosen' => true` work as on a select (a searchable country list with
[Chosen](chosen.md)).

## Validation

As [Select](select.md#validation): `required` (the placeholder's `' '` is
empty), and the value must be one of the options' values
(`Choose one of the options.`).

## Value

A string: the option's value (a code, a name or an index, per the table
above). `multiple` gives an array. The model's value selects the option only
when it equals an option value.

## Rendering

Widget `select`, as [Select](select.md#rendering). Theme `nata`,
`countryCodeValue` with `valueAsKey(false)`:

```html
<select id="f-cc" name="f[cc]" class="…" aria-describedby="f-cc-error"><option value=" "> -- Select Country -- </option><option value="AF">Afghanistan</option><option value="AX">Aland Islands</option>[…]<option value="PT" selected>Portugal</option>[…]</select>
```

## Client side

None of its own (see [Select](select.md#client-side), or [Chosen](chosen.md)
with `enableChosen`).

## Tips

- **A reliable country select** (codes as values, translated names), any
  `valueAsKey` setting:

  ```php
  $this->add([
      'name' => 'country',
      'element' => 'select',
      'label' => __('Country'),
      'placeholder' => __('Choose a country'),
      'options' => ['@valueAsKey' => true, 'PT' => __('Portugal'), 'ES' => __('Spain'), 'FR' => __('France')],
  ]);
  ```

- The names are English and not translated (`__()` is not applied), and the
  list is dated (e.g. "Swaziland", "Netherlands Antilles"). Another reason to
  keep your own list.
- The placeholder text has leading and trailing spaces; set `'placeholder'`
  to change it.
