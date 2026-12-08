# Language (`'element' => 'language'`)

Class `Nata\Form\Element\Language`, extends [`Select`](select.md). A select
of the languages of the framework's localisation catalogue
(`Nata\I18n\L10n`): the value of each option is the catalogue code (`en`,
`en-gb`, `pt`, `pt-br`…) and its text the language name; the option of the
current locale is preselected. It posts one code and the model gets it as a
string.

> **Known issue: the element cannot be built.** `Language::_catalog()` calls
> `L10n::catalog()` without a language, and `L10n::_translateLanguageName()`
> requires a string, so creating the element throws
> `TypeError: Nata\I18n\L10n::_translateLanguageName(): Argument #2 ($lang) must be of type string, null given`
> (whatever locale is set). Until it is fixed, use a [select](select.md) with
> your own list (see Tips). The rest of this page describes the intended
> behaviour, from the code.

## Example

```php
// intended use; fails today, see the known issue
$this->add([
    'name' => 'language',
    'element' => 'language',
    'label' => __('Language'),
]);
```

```smarty
{Form->field name='language'}
```

## Options

Everything of [Select](select.md#options) and the
[common options](../elements.md#common-options); no options of its own. The
catalogue options are loaded when the element is built, after the
`'options'` of the config (which come first in the list).

## Validation

As [Select](select.md#validation): `required`, and the value must be one of
the catalogue codes (`Choose one of the options.`).

## Value

A string: the catalogue code (`pt`, `en-gb`…). `multiple` gives an array.

## Rendering

Widget `select` (set again in `beforeRender()`), as
[Select](select.md#rendering). Each option is
`<option value="<code>">Language name</option>`; the option of the current
locale (`I18n::locale()`) is marked `selected`.

## Client side

None of its own.

## Tips

- **Preselection is always the current locale**: every option is created with
  `selected` when it is the user's language, so a single select shows two
  `selected` options when the record has another language, and the browser
  shows the last one in the list. Do not rely on it to show a stored value.
- **Workaround**, a select of the languages your app supports:

  ```php
  $this->add([
      'name' => 'language',
      'element' => 'select',
      'label' => __('Language'),
      'options' => ['@valueAsKey' => true, 'pt' => 'Português', 'en' => 'English', 'es' => 'Español'],
  ]);
  ```

  Language names are usually written in their own language, so they are not
  passed through `__()`.
