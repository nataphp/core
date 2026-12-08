# Recipes

Common results, from the form class to the template. Each recipe links to
the page that explains it in full. The option arrays assume
`OptionRegistry::valueAsKey(true)` (key = value), which apps set in
`config/bootstrap.inc.php`; see
[select](elements/select.md#keys-and-values-optionregistryvalueaskey).

Elements are added with `$this->add(['name' => …, …])` or
`$this->addElement('name', […])`. `$this->add('name', […])` makes a group of
rows, not an element ([why](form.md#adding-elements)).

## Layout

### Two fields side by side

Same `row` in the form class (a name, not a number):

```php
$this->add(['name' => 'first_name', 'element' => 'text', 'label' => __('First name'), 'row' => 'name']);
$this->add(['name' => 'last_name', 'element' => 'text', 'label' => __('Last name'), 'row' => 'name']);
```

One column on phones, two from `md` up. When the layout is a decision of the
page rather than of the form, put `{Form->field}` calls in your own grid
instead. See [two columns and grids](helper.md#two-columns-and-grids).

### Label on the left

```smarty
{Form->open form='Settings' layout='horizontal'}
```

One field back on top: `{Form->field name='bio' layout='default'}`. See
[horizontal](helper.md#horizontal).

### A search or filter bar

```smarty
{Form->open form='Search' class='flex items-start gap-2'}
    {Form->field name='q' label='placeholder' field_class='flex-1'}
    {Form->field name='category' label=false field_class='w-48' attrs=['aria-label' => __('Category')]}
    {Form->button name='search'}
{Form->close}
```

`label='placeholder'` keeps an accessible name. See
[inline](helper.md#inline-a-search-bar-a-filter).

### A floating label, or any markup of your own

Take the field apart with `fieldData()` and keep the wrapper class, the
error box and the ids that `aria-describedby` names. See
[rendering a field part by part](helper.md#rendering-a-field-part-by-part).

## Labels and hints

### "(optional)" on every field that is not required

```php
// config/bootstrap.inc.php
Configure::write('Form.themes.nata.optionalCue', true);   // or a text of your own
```

Not shown on a lone checkbox or switch, where "no" is an answer. One field
only: `'label.suffix' => __('(optional)')`. See [theme options](helper.md#theme-options)
and [Label](../../src/Form/README.md#label).

### A hint next to the label

```php
$this->add([
    'name' => 'iban',
    'element' => 'text',
    'label' => __('IBAN'),
    'tooltip' => __('You find it on your bank statement.'),
]);
```

A button next to the label opens the bubble. It works with the keyboard,
and the control's `aria-describedby` names the bubble. Longer help
belongs in `description`. See [common options](elements.md#common-options).

### A unit after the label or the control

```php
'label' => ['text' => __('Weight'), 'suffix' => '(kg)'],   // after the label, muted
'append' => 'kg',                                          // after the control (input types)
```

See [Label](../../src/Form/README.md#label) and [input](elements/input.md).

## Choices

### A yes/no switch

A setting or a consent, where off means "no":

```php
$this->add([
    'name' => 'newsletter',
    'element' => 'checkbox',
    'multiple' => false,
    'options' => [1 => __('Send me the newsletter')],
    'widget' => 'toggle',
]);
```

A single checkbox needs both `'multiple' => false` and exactly one option.
A question that must be answered ("not answered" is not "no") is a
[yesno](elements/yesno.md) or a [radio](elements/radio.md) with `required`.
See [checkbox](elements/checkbox.md#tips).

### A short list as buttons

```smarty
{Form->field name='size' widget='segmented'}
```

These are still radios, so they work without JavaScript and with the
keyboard. See [radio](elements/radio.md).

### A field shown only for one choice

```php
$this->add([
    'name' => 'subject',
    'element' => 'select',
    'label' => __('Subject'),
    'options' => ['order' => __('An order'), 'other' => __('Something else')],
]);
$this->add([
    'name' => 'subject_other',
    'element' => 'text',
    'label' => __('Which subject?'),
    'showWhen' => ['subject' => 'other'],
    'required' => fn ($element) => $element->form()->elements()->get('subject')->value() === 'other',
]);
```

`showWhen` only hides the field in the browser. The `required` Closure
makes the server ask for it only when it is shown. Watch a select or a
text field. Watching a list of radios or checkboxes does not work today. See
[conditional fields](form.md#conditional-fields).

## Values

### A price in euros, stored as cents

```php
$this->add([
    'name' => 'price',
    'element' => 'number',
    'label' => __('Price'),
    'decimals' => 2,
    'min' => 0,
    'append' => '€',
    'parse' => fn($euros) => is_float($euros) || is_int($euros) ? (int)round($euros * 100) : $euros,
    'format' => fn($cents) => number_format($cents / 100, 2, ',', '.'),
]);
```

The validation sees the cents, so `min` is in cents too. Any `number` in a
locale whose thousands separator is `.` needs a `format` like this one, or
an edited value is read back wrong. See [number](elements/number.md#tips).

### A date with the browser's own input

```php
$this->add(['name' => 'birthday', 'element' => 'date', 'label' => __('Birthday'), 'maxDate' => 'today', 'datePicker' => false]);
```

For every date field of a theme, use `Configure::write('Form.themes.<name>.datePicker', false)`.
The value is written and posted as `Y-m-d`, while the app keeps its
`dateFormat`. With the picker, keep `dateFormat` as `Y-m-d`. See
[date](elements/date.md#tips).

### An end date after the start date

```php
public function afterValidation($event, $valid) {
    if ($valid && $this->data('ends') < $this->data('starts')) {
        $this->elements()->get('ends')->error(__('The end must be after the start.'));
        $event->data('valid', false);
    }
}
```

Set `$event->data('valid', false)` as well as the error, or the controller
still sees a valid form. See [rules across fields](form.md#rules-across-fields-aftervalidation).

### "This email is already registered"

In the controller, after validating:

```php
if ($form->isValid() && $this->Users->exists(['email' => $user->email])) {
    $form->invalidate('email', __('This email is already registered.'));
}
```

To check it as the user leaves the field, add `'liveValidate' => true` and
do the check in the element's `validation` callback. See
[errors from the controller](form.md#errors-from-the-controller) and
[live validation](form.md#live-validation).

### A password on an edit form

Do not bind the element to the hashed column: an empty password field is
valid and would save `''`. Name it `new_password` and hash it into
`password` only when it is not empty. See [password](elements/password.md#tips).

## Buttons

### Save draft, Publish, Preview

```smarty
<button type="submit" formaction="?do=draft">{__('Save draft')}</button>
<button type="submit" formaction="?do=publish">{__('Publish')}</button>
<button type="submit" formaction="/news/preview" formtarget="_blank">{__('Preview')}</button>
```

An AJAX form is sent to the `formaction` of the pressed button. A button
with a `formtarget` other than `_self` (or with `data-nata-no-ajax`) is sent
by the browser, for example to open the preview in another tab. A button
outside the form works too, with `form="<form id>"`. Requires 3.1.4. See
[several submit buttons](javascript.md#several-submit-buttons).
