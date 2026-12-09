# HtmlTag (`'element' => 'htmlTag'`)

Class `Nata\Form\Element\HtmlTag`, extends `Nata\Form\Element` (see
[common options](../elements.md#common-options)). Meant to put a piece of
markup among the fields (a heading, a separator, a paragraph) as an element,
so it keeps its place in `{Form->fields}` and in the form's order. It is
read-only: nothing is posted and the model gets nothing.

> **Broken in 3.0: do not use it.** Loading the class is a PHP fatal error:
>
> ```
> Fatal error: Declaration of Nata\Form\Element\HtmlTag::render() must be
> compatible with Nata\Form\Element::render(array $options = [])
> ```
>
> (`src/Form/Element/HtmlTag.php:82`, `render()` without the `$options`
> parameter). Any form that adds an `htmlTag` stops the request. The rest of
> this page describes what the class is written to do, for when it is fixed,
> and the alternatives to use now.

## Example

```php
// Intended use, once HtmlTag::render() is fixed
public function initialize() {
    $this->add([
        'name' => 'billing_heading',
        'element' => 'htmlTag',
        'tag' => 'h3',
        'text' => __('Billing'),
        'attrs' => ['class' => 'mt-6 text-lg font-semibold'],
    ]);

    $this->add([
        'name' => 'divider',
        'element' => 'htmlTag',
        'html' => '<hr class="my-6">',
    ]);
}
```

```smarty
{Form->field name='billing_heading'}
```

## Options

| Option | Type | Default | Effect |
|---|---|---|---|
| `tag` | string | `null` | The tag to write (`h3`, `p`, `div`…), with the element's `attrs`. Without it, `html` is written as is. |
| `text` | string | `null` | Content of the tag. Wins over `html` when both are given. Despite its name it is **not escaped** either (`Html::elem()` writes the content as is): escape user data yourself. |
| `html` | string | `null` | Raw HTML: the content of the tag, or the whole output when there is no `tag`. Not escaped. |

Methods `tag()`, `text()`, `html()` get and set the same values. Like
[staticText](staticText.md), its `initialize()` does not call the parent's,
and it is always read-only.

## Validation

None (read-only).

## Value

None. Do not give it a `value`: as for every read-only element, a default is
written to an empty model property of the same name on submit.

## Rendering

`HtmlTag::render()` replaces the whole field: no `field.tpl`, label,
description, error box, theme class or render options. It returns
`Html::elem($tag, $text ?: $html, $attrs)` when there is a `tag`, else `$html`.
The intended output of the example:

```html
<h3 class="mt-6 text-lg font-semibold">Billing</h3>
<hr class="my-6">
```

There is no `html_tag` widget, so `{Form->control name='…'}` on it would
throw "Form widget "html_tag" not found".

## Client side

None.

## Tips

What to use while it is broken:

- **Headings and sections**: markup in the template, such as a `<fieldset>`
  with a `<legend>` around `{Form->fields names=…}`
  ([grouping fields](../form.md#grouping-fields)).
- **A paragraph that looks like a field** (label and text): [staticText](staticText.md).
- **Markup inside `{Form->fields}`**: a theme layout (`'layout' => 'my_heading'`,
  `templates/Form/<theme>/my_heading.tpl`) on a [staticText](staticText.md),
  which receives `$field` and `$element`.
