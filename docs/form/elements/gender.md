# Gender (`'element' => 'gender'`)

Class `Nata\Form\Element\Gender`, extends [`Select`](select.md). A ready-made
`<select>` with two options, "Male" (`male`) and "Female" (`female`). The
label is "Gender" when you give none. The browser posts `male` or `female`,
and the model gets that string.

## Example

```php
namespace App\Form;

use Nata\Form\Form;

class Profile extends Form {

    public function initialize() {
        $this->add([
            'name' => 'gender',
            'element' => 'gender',
            'placeholder' => __('-- Select --'),
            'required' => true,
        ]);
    }

}
```

```smarty
{Form->field name='gender'}
```

## Options

Gender adds no options. It takes Select's options (`placeholder`,
`enableChosen`…, see [Select](select.md)) and the
[common options](../elements.md#common-options). It changes two things:

| What | Value |
|---|---|
| options | `__('Male') => 'male'`, `__('Female') => 'female'`, added at render time, after any `options` you give |
| label | `__('Gender')` when the label's text is `null`. `'label' => false` still removes it. |

## Validation

| Check | Message (msgid) |
|---|---|
| required and empty | `This field is required!` |
| an array posted without `multiple` | `Invalid value.` |

**The value is not checked against male/female.** The options are added only
when the element renders, and an element without options at validation time
skips the options check. So a crafted post of `other` is accepted and saved.

If you give your own `options`, they *are* checked, but without male and
female. So `'options' => ['other' => __('Other')]` refuses `male` with
`Choose one of the options.`, while the select shows all three.

The browser gets `required` when the field is required.

## Value

No parse and no format: the model gets the posted string. A model value
selects its option. An empty value is `null`.

## Rendering

The widget is `select`, with the theme class key `select`. Real output, theme
`nata`, with a placeholder:

```html
<div class="form-group f-g …">
  <div class="nata-field-head …"><label for="f-g" class="…">Gender</label></div>
  <select id="f-g" name="f[g]" class="…" aria-describedby="f-g-error">
    <option value=" ">-- Select --</option><option value="male">Male</option><option value="female">Female</option>
  </select>
  <div id="f-g-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

## Client side

None.

## Tips

- **Give a `placeholder`**, or "Male" is preselected and posted, and
  `required` can never fail.
- **Apps with `OptionRegistry::valueAsKey(true)`:** Gender writes its options
  as `[label => value]` whatever that setting is. With it on, the select shows
  `male`/`female` as text and posts the translated `Male`/`Female`
  (`Gender.php:31`). In such an app use a `select` with your own options.
- **More choices, or values checked on the server:** use a plain
  [`select`](select.md) (or a [`radio`](radio.md)) with your own options:

  ```php
  $this->add([
      'name' => 'gender',
      'element' => 'select',
      'label' => __('Gender'),
      'placeholder' => __('-- Select --'),
      'options' => [
          'female' => __('Female'),
          'male' => __('Male'),
          'other' => __('Other'),
          'undisclosed' => __('Prefer not to say'),
      ],
  ]);
  ```
