# Search (`'element' => 'search'`)

Class `Nata\Form\Element\Search`, extends [`Input`](input.md). A search box:
`<input type="search">` with a submit button right after it, in one group. It
posts one string (the query) and the model gets it as typed. It is meant for
filter and search forms, usually sent with GET.

## Example

```php
public function initialize() {
    $this->add([
        'name' => 'q',
        'element' => 'search',
        'label' => __('Search'),
        'placeholder' => __('Name, email or phone'),
        'widgetOptions' => ['button' => __('Find')],
    ]);
}
```

```smarty
{Form->field name='q'}
{Form->field name='q' label=false}   {* no label above; the button still reads "Find" *}
```

## Options

The options of [Input](input.md#options) except the addons (see Rendering);
Search adds none of its own. Widget option:

| Option | Type | Default | Effect |
|---|---|---|---|
| `widgetOptions.button` (or render `widget_options=['button' => …]`) | string | the element's label, else "Search" | Text of the submit button (escaped). |

## Validation

No rule of its own; the common rules apply (`required` puts `required` on
the input). An array posted to it fails with "Invalid value." unless
`multiple`.

## Value

As typed, not trimmed. No parse or format of its own.

## Rendering

Widget `search` (`Nata\Form\Widget\Search`): the input (`type="search"`,
theme class `input` plus `grouped`) and a `<button type="submit">` with the
theme class `search.button`, in the theme's `group`.

```html
<div class="form-group f-q w-full mb-5">
  <div class="nata-field-head mb-1.5"><label for="f-q" class="…">Search</label></div>
  <div class="flex w-full …">
    <input id="f-q" name="f[q]" type="search" class="… flex-1 min-w-0" placeholder="Name, email or phone" aria-describedby="f-q-error">
    <button type="submit" class="shrink-0 inline-flex … bg-blue-600 …">Find</button>
  </div>
  <div id="f-q-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

In `daisyui` the group is `join w-full` and the button `btn btn-primary join-item`.

The search widget ignores `prepend`, `append`, `prependButton`,
`appendButton` and `translate`. For a plain `type="search"` input without the
button, use the input widget: `'widget' => 'input', 'attrs' => ['type' => 'search']`
(or `{Form->field name='q' widget='input' attrs=['type' => 'search']}`).

## Client side

No script of its own. The button submits the form; in an AJAX form it is
sent like any submit button.

## Tips

- **Label shown twice**: by default the label is both the field's label and
  the button's text. Keep the label for screen readers only with
  `'label' => ['text' => __('Search'), 'hidden' => true]` (it gets
  `nata-sr-only`), drop it in the template with `label=false`, or give the
  button its own text with `widgetOptions.button`.
- The render option `label=false` does not change the element, so the button
  still shows the element's label. The button falls back to the translated
  "Search" only when the element itself has `'label' => false`.
- Several submit buttons in a filter form: the search button is a plain
  `type="submit"`; give it `formaction` with a [theme widget](../../../src/Form/README.md#5-widgets)
  if it must go elsewhere.
