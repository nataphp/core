# The template helper: `{Form->…}`

The `Form` View helper (`Nata\View\Helper\Form`) renders a form in a Smarty
template. The form class says *what* is asked; the template says *how it
looks*: the theme, the layout, the classes and the markup around each field.

This page is the complete reference of the helper. The architecture (themes,
the `field.tpl` contract, widgets) is in
[src/Form/README.md](../../src/Form/README.md); the form class and the
controller are in [Building forms](form.md); what an element can do is in
[Elements](elements.md) and its page under `elements/`.

- [Quick start](#quick-start)
- [The methods](#the-methods)
- [Render options](#render-options)
- [Finding an element](#finding-an-element)
- [What belongs to an opening](#what-belongs-to-an-opening)
- [Laying out a form](#laying-out-a-form)
- [Rendering a field part by part](#rendering-a-field-part-by-part)
- [Themes: choosing and switching](#themes-choosing-and-switching)
- [The invalid state, server and browser](#the-invalid-state-server-and-browser)
- [2.x calls](#2x-calls)
- [Known limitations](#known-limitations)

## Quick start

```smarty
{Form->open form='Posts' class='max-w-xl'}
    {Form->field name='title'}
    {Form->field name='email' label='placeholder'}
    {Form->fields}                  {* every field not rendered yet *}
    {Form->buttons}
{Form->close}                       {* hidden fields left, CSRF token, </form> *}
```

or the whole form in one call:

```smarty
{Form->render form='Posts'}
```

`{Form->field name='title'}` of a required text field with `'maxLength' => 80`,
in the `nata` theme:

```html
<div class="form-group post-title w-full mb-5">
  <div class="nata-field-head mb-1.5">
    <label for="post-title" class="…">Title<span class="text-red-500 ml-0.5" aria-hidden="true">*</span></label>
  </div>
  <input id="post-title" name="post[title]" type="text" class="…" required maxlength="80"
         aria-describedby="post-title-counter post-title-error">
  <span id="post-title-counter" class="…" data-nata-counter-for="post-title" data-max="80" data-limit-class="text-red-500">0/80</span>
  <div id="post-title-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
</div>
```

(Real output is on one line, `{strip}`ped; it is indented here to be read.)
Every field has the same parts: the wrapper (`form-group` and the control's id
as a class), the head (label, required cue, tooltip), the control, the counter
or description, and the error box, which is always there so the JavaScript can
fill it after an AJAX submission.

## The methods

| Method | Renders | Takes |
|---|---|---|
| [`open`](#open) | `<form …>`; starts the theme and layout of the fields inside | `form`, `config`, `theme`, `layout`, `class`, `attrs` |
| [`close`](#close) | the hidden fields not rendered yet (the CSRF token among them) and `</form>` | (none) |
| [`field`](#field) | a whole field: label, control, description, error | `name`, `form`, [render options](#render-options) |
| [`control`](#control) | the control only (`<input>`, `<select>`, a list of radios…) | `name`, `form`, render options |
| [`label`](#label) | the label only | `name`, `form`, render options |
| [`error`](#error) | the error box only | `name`, `form` |
| [`fields`](#fields) | the fields named, or every field, group and fieldset not rendered yet | `names`, `form`, render options |
| [`group`](#group) | a group of repeatable rows | `name` (one or `'a,b'`), `form`, render options |
| [`fieldset`](#fieldset) | a fieldset with its fields | `name` (one or `'a,b'`), `form`, render options |
| [`buttons`](#buttons-and-button) / `button` | the form's buttons, all or some | `names`/`name`, `form`, `class`, `replace_class`, `attrs` |
| [`element`](#element) | nothing: returns the `Element` (use with `assign=`) | `name`, `form` |
| [`render`](#render) | the whole form, `open` to `close` | as `open` |
| [`get`, `has`, `refererUrl`](#get-has-refererurl) | instances of the form, a test, the referer URL | see below |

Every method accepts `form=` (a form name or a `Form` instance); without it,
the helper uses the innermost open form, else the template's `$form`.
A name that does not exist renders nothing (no exception).

### open

```smarty
{Form->open}                                       {* the template's $form *}
{Form->open form='Users'}                          {* a form by name (FormRegistry) *}
{Form->open form=$searchForm}                      {* a Form instance *}
{Form->open form='Users' config=['action' => '/users/save']}
{Form->open form='Users' theme='daisyui' layout='horizontal'}
{Form->open form='Users' class='space-y-4 max-w-xl' attrs=['data-turbo' => 'false', 'role' => false]}
```

| Param | Effect |
|---|---|
| `form` | name or instance; default: the template's `$form`. Without any form, `open` throws a `FormException`. |
| `config` | passed to `$form->config(…)` before rendering (with a name, also to `FormRegistry::get()`) |
| `theme` | the theme of every field of this form (default `Form.theme`, else `nata`) |
| `layout` | the layout of every field of this form (`horizontal`, or any `<layout>.tpl` of the theme); also adds the class `form-<layout>` to `<form>` |
| `class` | **added** to the form's classes (`nata form-<name> form-ajax` stay: the scripts need them) |
| `attrs` | attributes of `<form>`; `class` inside is added; `false` or `null` **removes** an attribute that is not `data-*` |

What `open` writes:

```html
<form id="form-post" class="nata form-post form-ajax form-horizontal max-w-xl" data-detect-changes="false"
      action="/post" method="post" name="post" novalidate="novalidate" data-form="post"
      data-nata-form-theme="nata" data-x="1">
```

- `nata` makes the scripts take the form; `form-ajax` (the form's `ajax`
  option, on by default) sends it with `fetch()`; see
  [JavaScript](javascript.md#ajax-submission).
- `novalidate` is always there: the browser shows no bubbles, the messages are
  the server's.
- `data-nata-form-theme` names the theme used, for your CSS or scripts.
- Right after the tag comes the box of the form's own error
  (`$form->error()`): `<div id="form-<id>-error" class="nata-form-error"
  role="alert" data-nata-form-error><span data-nata-form-error-message></span></div>`.
  It is empty and hidden until there is an error (`nata-form-error--visible`);
  the script fills it from the JSON after an AJAX submission. Style it with
  the theme's `formError` class key.
- `open` never changes the form: the same form opened again starts clean.
- Between `open` and `close`, the template's `$form` is the form opened; the
  previous value is put back by `close` (so `{$form->form()}` works inside).

Openings can be nested in the template (a form inside a dialog template
included in another form's page); each call uses the innermost one.

### close

```smarty
{Form->close}
```

Renders every hidden field of the form (and of its fieldsets) not rendered yet
in this opening, the `_csrfToken` included, then `</form>`. Always close a form
you opened: the theme and layout of the opening stay in force until then.

### field

```smarty
{Form->field name='email'}
{Form->field name='name' class='input-lg' field_class='md:col-span-2'}
{Form->field name='bio' label=__('About you') description=__('Shown on your profile.') attrs=['rows' => 6]}
{Form->field name='q' label='placeholder'}
{Form->field name='terms' layout='horizontal'}
{Form->field name='status' widget='radio'}
{Form->field name='items.0.qty'}                    {* a field of a group row *}
```

The whole field, with the theme's `field.tpl` (or the layout asked for). A
hidden field, or `layout=false`, is its control alone. See
[Render options](#render-options) for every parameter.

### control

```smarty
{Form->control name='status'}
{Form->control name='title' replace_class=true class='my-input' attrs=['autofocus' => true]}
```

The control only, with everything the field would give it: theme classes,
constraint attributes (`required`, `maxlength`…), `aria-describedby`
(description, tooltip, counter, error ids), `aria-invalid`, `data-*`. It is
the same as `{Form->field … layout=false}`, but the control keeps its
`aria-describedby`: render the parts it points to (at least
[`{Form->error}`](#error)) or the ids lead nowhere.

### label

```smarty
{Form->label name='email'}
{Form->label name='email' label=__('Your email')}
```

```html
<label for="post-email" class="…"><span class="text-red-500 ml-0.5" aria-hidden="true">*</span> Email</label>
```

- The tag is the one the field template would use: `<label for>` for a form
  control, `<span id="<id>-label">` for a list of checkboxes or radios, an
  upload, a rating, an editor (their control has `aria-labelledby`).
- The required cue comes **before** the text here (the core `field.tpl` of
  `nata` puts it after; `daisyui` before).
- It takes the render options that change the label's text (`label`,
  `show_required`, `theme`), but not `class`: `class` is the control's. Style
  the label with a wrapper, the Label's own `class` (`'label.class' => …` in the
  form class), or the theme's `label` class.
- It has no "(optional)" cue and no tooltip. For those, build the head from
  `fieldData()` (see [part by part](#rendering-a-field-part-by-part)).

### error

```smarty
{Form->error name='email'}
```

```html
<div id="post-email-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
```

With an error: `class="nata-field-error nata-field-error--visible"` and the
message in the `<span>`. Always render it in a hand-made field: the
JavaScript writes the messages of an AJAX submission and of live validation
into `#<id>-error [data-nata-form-error-message]`.

### fields

```smarty
{Form->fields}                                   {* the rest of the form *}
{Form->fields names='name,email'}                {* those, in that order *}
{Form->fields names=['name', 'email'] class='input-sm' layout='horizontal'}
```

- Without `names`: every element (hidden ones included), group and fieldset
  of the form **not yet rendered in this opening**, in the form's order.
  Elements that share a `row` in the form class are put side by side
  (`row.tpl`, see [Two columns](#two-columns-and-grids)). A fieldset none of
  whose fields was rendered yet comes whole, with its `<fieldset>`; a fieldset
  some of whose fields were rendered gives only the rest of its fields, without
  its wrapper.
- With `names`: those elements one after the other (no rows), counted as
  rendered so `{Form->fields}` or `{Form->close}` will not repeat them.
- The render options apply to every field rendered; a field's own options (set
  in the form class) are lower in precedence, see [Precedence](#precedence).
  Without `names`, `layout` and `theme` are ignored (see
  [Known limitations](#known-limitations)): give them to `{Form->open}`.

### group

```smarty
{Form->group name='items'}
{Form->group name='items' class='input-sm' layout='horizontal'}
{Form->group name='phones,emails'}
```

The group with the theme's `group.tpl` (or the group's own `'template'`): the
rows, each with its header (title, remove button, collapse chevron), and the
"add another" button. The render options go to every field of every row. The
JavaScript adds, removes and collapses rows; see
[JavaScript: groups](javascript.md#groups-of-rows). How to configure a group is
in [Building forms](form.md).

### fieldset

```smarty
{Form->fieldset name='customer'}
{Form->fieldset name='customer' layout='horizontal'}
```

The fieldset with the theme's `fieldset.tpl` (or its own `'template'`), its
fields and its groups. The render options go to every field inside. Its fields
count as rendered. In the core templates the fieldset's `title` goes in the
`title` attribute and its `description` in the `<legend>`.

### buttons and button

```smarty
{Form->buttons}                                   {* all of them *}
{Form->buttons names='save,cancel'}
{Form->button name='save' class='w-full'}
{Form->button name='cancel' replace_class=true class='link link-hover'}
{Form->button name='delete' attrs=['formaction' => '/posts/delete', 'data-nata-no-ajax' => true]}
```

`button` is the same as `buttons` (one name). The classes:

- a button without classes of its own gets the theme's: `button.link` for a
  link (`'url' => …`), `button.submit` for a submit, `button` otherwise, plus
  `button.block` when the button is a block;
- `class` is added (`replace_class=true`: it replaces them);
- `attrs` sets attributes (a value given wins).

A **submit** button gets `form="<form id>"`, so it submits its form even when
you place it outside `<form>` (a sticky footer, a modal's footer). Give
`attrs=['form' => …]` to point it elsewhere. Several submit buttons with
different targets: see [JavaScript: several submit buttons](javascript.md#several-submit-buttons).

### element

```smarty
{Form->element name='email' assign=el}
{if $el->isRequired()}…{/if}
{assign var=fd value=$el->fieldData()}
```

Returns the `Element` (`assign=` is Smarty's: it stores the result instead of
printing it). Use it for what the helper does not do: a condition, its value
(`$el->getValueOutput()`), its `fieldData()` for a fully custom field. It does
not count the element as rendered.

### render

```smarty
{Form->render form='Posts'}
{Form->render form='Posts' theme='daisyui' layout='horizontal' class='space-y-4'}
```

`open`, every fieldset (or, without fieldsets, every element and group), every
button, `close`. It takes the parameters of `open`. Use it for forms whose
default look is enough (an admin form, a filter); write the template as soon as
you want to place anything yourself.

### get, has, refererUrl

Unchanged from 2.x:

```smarty
{Form->get form='Posts' assign=f}                          {* the Form *}
{Form->get field='email' first=true assign=el}              {* an element *}
{Form->get fields='name,email' assign=els}                  {* [name => Element] *}
{Form->get types='select,hidden' assign=els}                {* the elements of those types *}
{Form->get group='items' first=true assign=g}
{Form->get fieldset='customer' first=true assign=fs}
{Form->get button='save' first=true assign=b}
{Form->has field='newsletter' assign=hasNewsletter}
{if $hasNewsletter}…{/if}
<a href="{Form->refererUrl}">{__('Back')}</a>
```

## Render options

`field`, `control`, `label`, `fields`, `group` and `fieldset` take them. They
apply to that render only and never change the element: rendering the same
field twice gives the same HTML.

| Option | Value | Effect |
|---|---|---|
| `class` | string or list | **added** to the control's theme class (and to the element's own `attrs.class`) |
| `replace_class` | `true` | `class` **replaces** every other class of the control (theme, element, invalid) |
| `attrs` | array | attributes of the control; win over the generated ones. `'class'` inside is added like `class`; `false`/`null` **removes** an attribute that is not `data-*` (`attrs=['maxlength' => false]`); a `data-*` keeps `false` as the text `"false"`. `attrs=['id' => 'x']` renames the control and its label's `for`. |
| `label` | text, `false`, `'placeholder'` | the label's text; `false`: no label; `'placeholder'`: no visible label, its text becomes the `placeholder` (plus the required cue when required: `Email *`) and the control's `aria-label` |
| `description` | text or `false` | the help line under the control; `false` also hides the automatic length sentence ("Maximum length of …") |
| `placeholder` | text | the control's `placeholder` (wins over `label='placeholder'`'s) |
| `layout` | `'default'`, `'horizontal'`, `'<name>'`, `false` | the field template: `default` (`field.tpl`), `horizontal` (`horizontal.tpl`), any `<name>.tpl` of the theme, or `false`: the control alone. A missing template throws a `FormException`. |
| `field_class` | string | added to the field's wrapper |
| `widget` | name | another control for the same element: `toggle` (a checkbox or yes/no as a switch), `segmented` (a radio as buttons), `radio` (a select as radios), `textarea`, a widget of your theme (`widget/<name>.tpl`) or registered in `Form.widgets.<name>` |
| `widget_options` | array | values for the widget that are not HTML attributes, merged over the element's `widgetOptions` (see each element's page) |
| `show_required` | bool | shows the required cue without validating it (a file needed only on a new record) |
| `theme` | name | another theme for this field only |

The PHP spellings `replaceClass`, `fieldClass`, `widgetOptions` and
`showRequired` are accepted too (`$element->render(['fieldClass' => …])`).

### Precedence

Lowest first:

1. the theme's classes and the generated attributes;
2. the element's `attrs`, `widget`, `layout`, `widgetOptions` (form class);
3. the options of an enclosing call (`{Form->group}`, `{Form->fieldset}`,
   `{Form->fields}`, `layout`/`theme` of `{Form->open}`);
4. the options of the call itself.

```smarty
{Form->group name='items' class='input-sm'}            {* every field of every row gets input-sm *}
{Form->fieldset name='customer' layout='horizontal'}  {* label beside the control, in this fieldset *}
```

`layout` is the exception: an element's own `'layout'` (form class) wins over
the `layout` of `{Form->open}`, `{Form->fieldset}` and `{Form->group}`; only
`layout=` on the call that renders the field itself wins over it.

Two class rules worth knowing:

- `class` only adds: to remove a theme class from one control, use
  `replace_class=true` and give the whole list.
- The wrapper's theme class (`field`, `w-full mb-5` in `nata`) cannot be
  removed per field; change it for the theme
  (`Configure::write('Form.themes.nata.classes.field', 'w-full')`) or use a
  [layout](#a-layout-of-your-own) of your own.

## Finding an element

`name` finds, in order:

1. an element of the form (`email`);
2. an element of one of its fieldsets (`street`, when in a fieldset);
3. a field of a group row: `group.row.field` (`items.0.qty`; a nested name
   after the row, `items.0.address.city`, is the row element's name).

Groups and fieldsets are found by their names too, in the form or in any of
its fieldsets.

## What belongs to an opening

What the helper remembers (the fields already rendered, the hidden fields left)
belongs to each `{Form->open}` … `{Form->close}`, not to the form's name:

- two forms of a page with a field of the same name both get it;
- the same form opened twice (a form in a page and again in a dialog) gets its
  hidden fields and its token twice;
- `{Form->fields}` renders what *this* opening has not rendered.

Every form with method POST gets its `_csrfToken` hidden field (added by the
Form component, rendered by `close`). It is read-only: its value never comes
from the request, so a form refused and shown again keeps a valid token.

## Laying out a form

A field's look comes from three places: the theme's classes (the controls),
the theme's templates (the markup around them), and your template (where each
field goes). Pick the lowest level that gives you what you want.

### One column

The default: every field one under the other, full width.

```smarty
{Form->open form='Contact' class='max-w-lg mx-auto'}
    {Form->fields}
    <div class="flex justify-end gap-2">{Form->buttons}</div>
{Form->close}
```

### Two columns and grids

**From the form class**, elements with the same `row` key are rendered side by
side by `{Form->fields}`, `{Form->render}`, fieldsets and group rows, with the
theme's `row.tpl`:

```php
$this->add(['element' => 'text', 'name' => 'first_name', 'label' => __('First name'), 'row' => 'name']);
$this->add(['element' => 'text', 'name' => 'last_name', 'label' => __('Last name'), 'row' => 'name']);
```

```html
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
  <div><div class="form-group post-first_name …">…</div></div>
  <div><div class="form-group post-last_name …">…</div></div>
</div>
```

One column on phones, `md:grid-cols-<n>` (2 to 6 fields) from `md` up; the
grid's own classes are the theme's `row` class. `{Form->fields names=…}` and
`{Form->field}` do not group rows: they render what you name.

**From the template**, which is better when the layout is a page's design
decision, put the fields in your own grid:

```smarty
{Form->open form='Signup'}
<div class="grid grid-cols-1 md:grid-cols-2 gap-x-6">
    {Form->field name='first_name'}
    {Form->field name='last_name'}
    {Form->field name='email' field_class='md:col-span-2'}
    {Form->field name='postal'}
    {Form->field name='city'}
</div>
{Form->fields}
{Form->buttons}
{Form->close}
```

The field wrapper keeps its bottom margin (`mb-5` / `mb-4`): use `gap-x-*`
only, or change the theme's `field` class.

### Horizontal

The label on the left from `sm` up, on top on phones:

```smarty
{Form->open form='Settings' layout='horizontal'}       {* every field *}
{Form->field name='bio' layout='default'}               {* one field back on top *}
{Form->fieldset name='advanced' layout='horizontal'}    {* only a fieldset *}
```

```html
<div class="form-group post-email … flex flex-col gap-2 sm:flex-row sm:items-start">
  <div class="nata-field-head … pt-2.5 shrink-0 sm:w-1/4"><label for="post-email" …>Email</label></div>
  <div class="flex-1 min-w-0">
    <input id="post-email" …>
    <div id="post-email-error" class="nata-field-error">…</div>
  </div>
</div>
```

A field without a visible label keeps the label's column empty, so the
controls stay aligned (except with `label='placeholder'`). The label width
(`sm:w-1/4`) is in `horizontal.tpl`: to change it, copy the core's
`templates/Form/<theme>/horizontal.tpl` to your app's
`templates/Form/<theme>/horizontal.tpl` (the app's folder is read first).

### Inline (a search bar, a filter)

No label on screen, controls in a row:

```smarty
{Form->open form='Search' class='flex items-start gap-2'}
    {Form->field name='q' label='placeholder' field_class='flex-1'}
    {Form->field name='category' label=false field_class='w-48'}
    {Form->button name='search'}
{Form->close}
```

`label='placeholder'` keeps an accessible name (`aria-label`); with
`label=false`, give one (`attrs=['aria-label' => __('Category')]`) unless the
first option of the select says it. The wrappers keep the theme's bottom
margin, which in a row is usually what aligns them with the button; if not,
see [a layout of your own](#a-layout-of-your-own).

### Custom markup around the control

Keep the field whole and add around it:

```smarty
<div class="card">
    <div class="card-body">
        {Form->field name='plan' widget='segmented'}
        <p class="text-sm">{__('You can change your plan at any time.')}</p>
    </div>
</div>
```

Or take the control alone, when the design puts things between label and
control: see the next section.

### A layout of your own

A layout is a template next to `field.tpl` in your app:
`templates/Form/<theme>/<name>.tpl`, used with `layout='<name>'` (in the
template) or `'layout' => '<name>'` (in the form class). It gets `$field` (the
contract is in
[src/Form/README.md, `field.tpl` contract](../../src/Form/README.md#fieldtpl-contract))
and `$element`. For example, a compact field for inline forms:

```smarty
{* templates/Form/nata/inline.tpl *}
{strip}
<div class="{$field.class|replace:'mb-5':''}">
    {if $field.label !== ''}<{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass} nata-sr-only">{$field.label}</{$field.labelTag}>{/if}
    {$field.control}
    <div id="{$field.errorId}" class="{$field.errorClass}"><span data-nata-form-error-message>{$field.error}</span></div>
</div>
{/strip}
```

```smarty
{Form->open form='Search' layout='inline' class='flex gap-2'}
```

Keep `$field.class` (it has `form-group` and the id class), the error box with
its id and `[data-nata-form-error-message]`, and print the description, the
counter and the tooltip when you show them, since the control's
`aria-describedby` points to them. An app can also replace `field.tpl` itself
for a theme of its own (see [Themes](#themes-choosing-and-switching)).

## Rendering a field part by part

For a fully custom UI, build the field yourself from its parts. The control
keeps every attribute the theme and the element give; `fieldData()` gives the
rest (ids, texts, classes, state) exactly as `field.tpl` gets it.

```smarty
{Form->element name='email' assign=el}
{assign var=fd value=$el->fieldData()}
<div class="{$fd.class} flex items-center gap-3">
    <div class="w-32">{Form->label name='email'}</div>
    <div class="flex-1">
        {Form->control name='email'}
        {if $fd.description}<p id="{$fd.descriptionId}" class="text-xs">{$fd.description}</p>{/if}
        {$fd.counter}
        {Form->error name='email'}
    </div>
    {$fd.tooltipHtml}
</div>
```

```html
<div class="form-group post-email w-full mb-5 flex items-center gap-3">
  <div class="w-32"><label for="post-email" class="…"><span class="…" aria-hidden="true">*</span> Email</label></div>
  <div class="flex-1">
    <input id="post-email" name="post[email]" type="email" class="…" required
           aria-describedby="post-email-description post-email-error">
    <p id="post-email-description" class="text-xs">We never share it.</p>
    <div id="post-email-error" class="nata-field-error"><span data-nata-form-error-message></span></div>
  </div>
</div>
```

What to keep so everything works:

| Keep | Why |
|---|---|
| `$fd.class` on the wrapper (or at least `form-group` and `$fd.id`) | the scripts find the field by `.<id>` and `.form-group` (invalid state, `showWhen`) |
| the error box (`{Form->error}`) | AJAX and live validation write there |
| `id="{$fd.descriptionId}"` on the description, `$fd.counter`, `$fd.tooltipHtml` | the control's `aria-describedby` names them |
| `$fd.labelTag`/`$fd.labelAttrs` when you write the label by hand | `for` or the `id` that `aria-labelledby` names |

The texts of `$fd` are already escaped: print them as they are. Pass render
options to `fieldData()` as an array, as `{Form->field}` would get them:
`$el->fieldData(['label' => 'placeholder'])`.

A design with the label after the control (floating labels, a checkbox card):

```smarty
{Form->element name='email' assign=el}
{assign var=fd value=$el->fieldData()}
<div class="{$fd.class} relative">
    {Form->control name='email' placeholder=' ' class='peer'}
    <label for="{$fd.id}" class="absolute left-3 top-2 text-sm transition peer-focus:-top-2 peer-[:not(:placeholder-shown)]:-top-2">{$fd.label}</label>
    {Form->error name='email'}
</div>
```

## Themes: choosing and switching

| Where | How | Scope |
|---|---|---|
| the app | `Configure::write('Form.theme', 'daisyui')` in `config/bootstrap.inc.php` | every form (default: `nata`) |
| one form | `{Form->open form='X' theme='daisyui'}` or `{Form->render form='X' theme='daisyui'}` | that opening |
| one group, fieldset or field | `theme='nata'` on `{Form->group}`, `{Form->fieldset}`, `{Form->field}`, `{Form->fields}` | that call |

A form class never chooses its theme (`'theme'` in a form's configuration
throws, see the upgrade notes in the README).

The core ships two themes, both with Tailwind classes:

| | `nata` | `daisyui` |
|---|---|---|
| CSS needed | Tailwind | Tailwind + daisyUI |
| Controls | plain Tailwind (`rounded-lg border-gray-300 …`) | daisyUI components (`input input-bordered`, `select`, `toggle`, `btn`) |
| Label | `<label class="…">Name<span>*</span></label>` | `<label class="label"><span class="label-text"><span>*</span> Name</span></label>` |
| Required cue | after the text | before the text |
| Invalid | control `border-red-500`, label `text-red-500` | control `input-error`/`select-error`/`textarea-error`; label unchanged |
| Field spacing | `mb-5`, head `mb-1.5` | `mb-4` |

Tailwind must see the theme's classes: add
`@source "../vendor/nataphp/core/src/Form/Theme.php";` to your CSS (see the
README).

### Theme options

A theme (yours, or a core one changed key by key) is configured under
`Form.themes.<name>`. Full description in
[src/Form/README.md, Themes](../../src/Form/README.md#2-themes) and
[Attributes](../../src/Form/README.md#attributes); the keys at a glance:

| Key | Value | Effect |
|---|---|---|
| `extends` | theme name, `null` | templates and classes not given come from it (an app theme extends `nata` by default) |
| `classes` | class map | the classes of every part ([class keys](../../src/Form/README.md#class-keys)); a dotted key falls back to the shorter one (`input.color` → `input`) |
| `labelable` | `['<widget>' => false]` | a widget that is not a form control: `span` label and `aria-labelledby` |
| `constraints` | `['maxlength' => false, …]` | leave out a generated constraint attribute (`required`, `minlength`, `maxlength`, `min`, `max`, `step`, `pattern`) for all the theme's forms |
| `groups` | `'role'` (default) or `'fieldset'` | how a list of checkboxes or radios is named: a `span` label and `role="group"`, or a `<fieldset>` with the label as `<legend>` |
| `counter` | bool (default `true`) | a field with only a maximum length shows `37/100`; `false`: the sentence "Maximum length of 100 characters" |
| `lengthHint` | bool (default `true`) | `false`: no automatic length sentences |
| `datePicker` | bool (default `true`) | `false`: date, datetime and time fields are the browser's own inputs, without the JavaScript picker |
| `optionalCue` | `true`, a text, `false` (default) | "(optional)" after the label of every field that is not required (not on a lone checkbox or switch) |

```php
// config/bootstrap.inc.php
Configure::write('Form.theme', 'daisyui');
Configure::write('Form.themes.daisyui.optionalCue', true);
Configure::write('Form.themes.daisyui.datePicker', false);
Configure::write('Form.themes.daisyui.classes.input', 'input input-sm w-full');
```

After changing a theme's configuration at run time (tests), call
`Nata\Form\Theme::reset()`.

### Switching the look of one part

Per call, without a new theme:

```smarty
{Form->field name='notes' class='textarea-lg' attrs=['rows' => 8]}         {* bigger *}
{Form->field name='status' replace_class=true class='select select-ghost'} {* another style *}
{Form->field name='featured' widget='toggle'}                               {* a switch *}
{Form->field name='size' widget='segmented'}                                {* buttons *}
```

For the whole app, change the theme's class map; for markup, override the
theme's template in `templates/Form/<theme>/` of your app.

## The invalid state, server and browser

When the server renders a field with an error (a native POST shown again), the
field gets `nata-field--invalid` on the wrapper, the theme's invalid classes on
the control (`invalid`, `invalid.<key>`), `aria-invalid="true"`, and the error
box `nata-field-error--visible` with the message.

After an AJAX submission the JavaScript sets `nata-field--invalid`,
`is-invalid` and `aria-invalid="true"`, and fills the error box, but it does
**not** add the theme's invalid classes (nor `nata`'s `text-red-500` on the
label). To look the same both ways, style the state from the hooks both set:

```css
.nata-field--invalid label { color: var(--color-red-500); }
[aria-invalid="true"] { border-color: var(--color-red-500); }
```

## 2.x calls

These still work and raise `E_USER_DEPRECATED` once per template:

| 2.x | 3.x |
|---|---|
| `{Form->render field='x' add_class='y'}` | `{Form->field name='x' class='y'}` |
| `{Form->render fields='a,b'}`, `types='select'` | `{Form->fields names='a,b'}` |
| `{Form->render group='g'}` | `{Form->group name='g'}` |
| `{Form->render fieldset='f'}` | `{Form->fieldset name='f'}` |
| `{Form->render button='save'}` | `{Form->button name='save'}` |
| `add_class=` on any call | `class=` |

`{Form->open fieldset='f'}` and `{Form->close fieldset='f'}` (2.x) write a bare
`<fieldset>` and `</fieldset>`. `{Form->render form=…}` alone is not
deprecated.

## Known limitations

As of 3.1.4:

- `{Form->render}` of a form **with fieldsets** renders only the fieldsets and
  the buttons: elements outside the fieldsets, the `_csrfToken` among them,
  are not rendered. Write the template (`open`, `{Form->fieldset}`…, `close`)
  for such a form.
- Rendering a group of a fieldset with `{Form->group}` and then calling
  `{Form->fields}` renders that group again with its fieldset. Render the
  fieldset with `{Form->fieldset}` instead, or name the fields.
- `{Form->fields}` without `names` ignores `layout=` and `theme=` (its `class`,
  `attrs` and the other options work). Set the layout on `{Form->open}`, or
  name the fields.
