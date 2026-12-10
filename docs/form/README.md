# Forms: developer guide

How to build forms with NataPHP and get the result you want on the page.
The architecture (themes, the renderer, the `field.tpl` contract, widgets,
upgrading from 2.x) is in [src/Form/README.md](../../src/Form/README.md);
these pages are the reference and the practice.

| Page | What it covers |
|---|---|
| [Building forms](form.md) | The `Form` class, grouping fields, groups of rows, conditional fields, translation, and the controller side: validating, saving, AJAX answers. |
| [Elements](elements.md) | What every element has in common (label, rules, attributes, value), and the index of the element types. |
| [Element reference](elements.md#element-types) | One page per element type: its options, validation, value, rendering and client side. |
| [The template helper](helper.md) | `{Form->…}` in Smarty: opening and closing, rendering a field whole or part by part, layouts, render options, themes. |
| [JavaScript](javascript.md) | The bundles, AJAX submission, validation display, every `data-*` attribute and event. |
| [Recipes](recipes.md) | Common UI results, from the form class to the template. |
| [Bot protection](bot-protection.md) | `botProtection()`: a trap field, a signed time, one submission per form shown, a proof of work and a rate limit for public forms, without a CAPTCHA or third-party script. |

## Where to start

- A first form: [Building forms](form.md), then the worked example at its end.
- "What can this field do?": its page in the [element reference](elements.md#element-types).
- "How do I get this layout?": [the template helper](helper.md) and the
  [recipes](recipes.md).
- A public form that gets spam: [Bot protection](bot-protection.md).
- A theme or a control of your own: [src/Form/README.md](../../src/Form/README.md#2-themes).
