# Autocomplete (`'element' => 'autocomplete'`)

Class `Nata\Form\Element\Autocomplete`, extends [`Text`](text.md). A text
input turned by the bundled **Flexdatalist** library into a search-as-you-type
field: suggestions come from a URL of your app or from a static list, and the
field keeps one value or a list of tags (`multiple`). What is posted depends
on `multiple` and `valueProperty`:

| Setup | Posted (one hidden input `f[x]`) | Model gets |
|---|---|---|
| single | the text, or the chosen item's `valueProperty` (`7`) | a string (`'7'`) |
| `multiple` | `a,b` (comma-separated) | `['a', 'b']` |
| `multiple` + `valueProperty` `'*'` or an array | JSON `[{"id":1,"name":"A"}]` | the decoded array |

From the model to the field it goes the other way: an entity, an array of
entities or of arrays (a `belongsToMany` association, say) is reduced to its
`valueProperty` values, then written as CSV or JSON.

## Example

A single autocomplete over users, keeping the id:

```php
$this->add([
    'name' => 'author_id',
    'element' => 'autocomplete',
    'label' => __('Author'),
    'required' => true,
    'url' => ['controller' => 'Users', 'action' => 'autocomplete'],
    'searchIn' => ['name', 'email'],          // properties matched by the keyword
    'visibleProperties' => ['name', 'email'], // shown in each suggestion
    'textProperty' => '{name}',               // shown in the field once chosen
    'valueProperty' => 'id',                  // posted
    'selectionRequired' => true,              // free text is not accepted
    'searchMinLength' => 2,
]);
```

Free tags, from a static list, each checked on the server:

```php
$this->add([
    'name' => 'emails',
    'element' => 'autocomplete',
    'label' => __('Invite'),
    'multiple' => true,
    'searchData' => [['label' => 'ana@example.com'], ['label' => 'rui@example.com']],
    'limitOfValues' => 10,
    'valueValidation' => fn($value, $position, $element) => filter_var($value, FILTER_VALIDATE_EMAIL) !== false
        ? true
        : __('"%s" is not an email.', $value),
]);
```

```smarty
{Form->field name='author_id'}
{Form->field name='emails' placeholder=__('Type an email and press Enter')}
```

The endpoint for the first example (see [Server endpoint](#server-endpoint)):

```php
// App\Controller\Users
public function autocomplete() {
    $load = (string)$this->request->query('load');
    $keyword = trim((string)$this->request->query('keyword'));

    $query = $this->Users->find()->select(['id', 'name', 'email']);
    if ($load !== '') {
        // the field's current value(s), to show their text when the form opens
        $query->where(['Users.id IN' => explode(',', $load)]);
    } else {
        $query->where(['Users.name LIKE' => '%' . $keyword . '%'])->limit(20);
    }

    $this->set('results', $query->toArray());   // answered as {"results": [...]}
}
```

## Options

Common options are in [Elements](../elements.md#common-options); the text
input's (`placeholder`, `prepend`, `append`, `translate`, length rules…) in
[Text](text.md). Autocomplete's own (each becomes a `data-*` attribute that
Flexdatalist reads):

| Option | Type | Default | Effect |
|---|---|---|---|
| `url` | string\|array | none | URL of the suggestions (`Router::url()`, so a route array works). `data-url`. |
| `searchData` | array\|string | `[]` | Static items (`[['label' => 'php'], …]`, or a list of objects), searched in the browser; a URL string is fetched once. `data-data`. |
| `requestType` | string | `'get'` | `'get'` or `'post'` for `url`. `data-request-type`. See CSRF in Tips. |
| `cache` | bool | `true` | Cache the URL's answers in `localStorage` (60 s per keyword). **`false` is ignored** (known issue); use `'attrs' => ['data-cache' => false]`. |
| `searchMinLength` | int | `3` | Characters typed before searching; `0` shows everything on focus. `data-min-length`. |
| `searchIn` | string\|array | Flexdatalist: `['label']` | Item properties matched by the keyword (local filtering). `data-search-in`. |
| `searchContain` | bool | `false` | Match anywhere in the text, not only at the start; also sent to the URL as `contain`. |
| `searchByWord` | bool | `false` | Split the keyword on spaces and match each word. |
| `searchDisabled` | bool | `false` | No local filtering: show exactly what the URL answers. |
| `textProperty` | string | first of `searchIn` | Text shown for a chosen item: a property, or a pattern `'{name} ({email})'`. |
| `valueProperty` | string\|array | none (the text) | What is kept and posted: a property (`'id'`), several (`['id', 'name']`, posted as JSON), or `'*'` (the whole item as JSON). |
| `visibleProperties` | string\|array | `searchIn` | Properties shown in each suggestion (patterns allowed; a property named `thumb` is shown as an image). |
| `groupBy` | string | none | Group the suggestions by this property. |
| `maxShownResults` | int | `100` | Suggestions shown at most (`0`: all). |
| `noResultsText` | string | `__('No results found for "{keyword}"')` | Shown when nothing matches. |
| `focusFirstResult` | bool | `false` | Highlight the first suggestion, so Enter picks it. |
| `selectionRequired` | bool | `false` | Only a suggestion can be the value (Flexdatalist disables free text). |
| `multiple` | bool | `false` | Tags: several values, posted as CSV (or JSON). |
| `limitOfValues` | int | `0` | Most tags (`0`: no limit). |
| `collapseAfterN` | int\|false | `10` | Collapse tags after N into a "{count} More" button; `false`: never. |
| `collapsedValuesText` | string | `__('{count} More')` | Text of that button. |
| `relatives` | string\|array | none | CSS selector(s) of other fields whose values are sent with each request (an array is joined with `,`; `{n}` is the group row's index). |
| `chainedRelatives` | bool | `false` | Disable the field while all `relatives` are empty. |
| `showAddNewItem` | bool | `false` | When nothing matches, offer an item "Add …" that dispatches `addnew:flexdatalist`. |
| `addNewItemText` | string | `__('Add "{keyword}".')` | Text of that item. |
| `addNewUrl` | string | none | URL of a quick-create form opened in a dialog when "Add …" is clicked (see Client side). |
| `valueValidation` | Closure | none | `fn($value, $position, $element)`: `true`, or an error text, per tag. Only with `multiple` and without `selectionRequired`. |

Getters/setters with the same names exist (`url()`, `cache()`,
`searchData()`, `searchContain()`, `searchMinLength()`, `noResultsText()`,
`maxShownResults()`, `relatives()`, `chainedRelatives()`, `valueProperty()`,
`textProperty()`, `visibleProperties()`, `groupBy()`, `searchIn()`,
`searchByWord()`, `requestType()`, `selectionRequired()`,
`focusFirstResult()`, `showAddNewItem()`, `addNewItemText()`, `addNewUrl()`).

Any other Flexdatalist option is set with an attribute, which wins over the
generated ones: `'attrs' => ['data-search-delay' => 500, 'data-cache-lifetime' => 600, 'data-keyword-param-name' => 'q', 'data-results-property' => 'items']`.

## Validation

- `required`: an empty field gives `This field is required!`.
- **Per tag**, with `valueValidation` (multiple, no `selectionRequired`): each
  value is passed to the callback; the values that fail give one field error,
  always `"xyz" is invalid.` / `"xyz" and "foo" are invalid.` (`%s is invalid.` /
  `%s are invalid.`). A text returned by the callback is not that error: it
  goes, per value, into the element's JSON (`valueError`: `index`, `value`,
  `error`, default `"%s" is invalid.`), and `nata.form.js` marks those tags
  with `has-error`.
- Length and match rules of [Text](text.md) apply to the posted text (a single
  field) or to each value (multiple).
- An array where one value is expected: `Invalid value.` This is the case of a
  **single** autocomplete with `valueProperty` `'*'` or an array (its JSON is
  decoded to an array): see the known issues in Tips.
- The values are **not** checked against the URL's results: with
  `selectionRequired` the browser only lets suggestions in, but a forged
  request can post anything. Check ids in the controller or a model rule.

## Value

See the table at the top. More detail:

- Single, no `valueProperty`: the text in the field (typed or chosen).
- Multiple, no JSON: `explode(',')`, so a value cannot contain a comma.
- The control shows the model value formatted back (`3,4` or JSON), and
  Flexdatalist then asks the URL for those values (`load=3,4`) to show their
  text: the endpoint must answer `load`.
- `(string)$element` is meant to fill `textProperty` with the value, but it
  reads the wrong object and returns the pattern itself (`{name}`), or throws a
  `TypeError` without `textProperty`. Do not use it.

## Rendering

Widget `input` (`type="text"`, theme class `input`) with the class
`flexdatalist` and the `data-*` options. Real output, theme `nata`, first
example with a value:

```html
<div class="form-group f-author_id w-full mb-5"><div class="nata-field-head mb-1.5"><label for="f-author_id" class="block text-sm font-medium text-gray-700">Author</label></div><input id="f-author_id" name="f[author_id]" type="text" value="7" class="… flexdatalist" aria-describedby="f-author_id-error" data-url="/users/autocomplete" data-cache="true" data-data="[]" data-search-contain="false" data-search-disabled="false" data-min-length="2" data-max-shown-results="100" data-chained-relatives="false" data-value-property="id" data-text-property="{name}" data-visible-properties="[&quot;name&quot;,&quot;email&quot;]" data-collapse-after-n="10" data-collapsed-values-text="{count} More" data-search-in="[&quot;name&quot;,&quot;email&quot;]" data-limit-of-values="0" data-no-results-text="No results found for &quot;{keyword}&quot;" data-selection-required="true" data-focus-first-result="false" data-search-by-word="false" data-request-type="get" data-show-add-new-item="false" data-add-new-item-text="Add &quot;{keyword}&quot;."><div id="f-author_id-error" class="nata-field-error"><span data-nata-form-error-message></span></div></div>
```

`multiple` adds the `multiple` attribute (name stays `f[x]`, no `[]`);
`relatives` gives `data-relatives="#f-country"`. Flexdatalist then hides this
input (it keeps the value) and inserts a visible "alias" input, or a
`ul.flexdatalist-multiple` of tags; style them with
`flexdatalist.css` (loaded automatically) and your theme.

## Server endpoint

Flexdatalist calls `url` (GET by default) with the headers
`Accept: application/json` and `Flexdatalist-request: true`, so a NataPHP
controller answers with the JSON view: every view variable, hence
`$this->set('results', $rows)` gives `{"results": [...]}`.

| Parameter | When | Value |
|---|---|---|
| `keyword` | each search | what was typed |
| `contain` | each search | `searchContain` (`true`/`false`) |
| `selected` | each search | the current value (CSV/JSON) |
| `original` | each search | the value when the page loaded |
| `load` | when the field opens with a value, or a value is set | the value(s) to resolve, comma-separated |
| `relatives` | with `relatives` | the related fields (see known issue) |

The answer: an array of items, or an object with `results` (another key with
`data-results-property`). Each item is an object with the properties named in
`searchIn`, `visibleProperties`, `textProperty`, `valueProperty`, `groupBy`
(and `thumb` for an image). **The browser filters the answer again** by
`searchIn` (from the start of the text unless `searchContain`): return items
whose `searchIn` properties contain the keyword, or set `searchDisabled`
when the server's matching is different (full-text, accents, other columns).

## Client side

`nata.form.js` (`components/autocomplete.js`) runs on every
`input.flexdatalist` inside a `form.nata` (every form of the helper):

- loads `/nata/vendor/flexdatalist/flexdatalist.js` and `.css` once
  (prefixed by `<html data-base-url>`), then `Flexdatalist.init()` on the
  inputs;
- repeatable groups: destroys instances of a removed row, cleans a cloned
  row, starts Flexdatalist on the new row and renumbers its `data-relatives`;
- after an AJAX validation, marks the tags at the `valueError` positions
  with `has-error`;
- **quick add** (`addNewUrl` with `showAddNewItem`): clicking "Add …" opens a
  `nata.dialog.modal` with `addNewUrl?name=<keyword>`; the form inside is
  posted with `fetch` (JSON). The answer is either a Nata form answer
  (`{"form": {…}, "id": 12}`: errors are shown in the dialog, and when
  `form.isValid` the new id is added) or `{"success": true, "id": 12}` /
  `{"success": false, "error": "…"}` (shown in the dialog's `[data-error]`).
  The id is set (single) or added (multiple) as the value, then loaded
  through `load` like any value.

Events on the original input (`input.addEventListener(…)`):
`init:flexdatalist`, `select:flexdatalist`, `change:flexdatalist`,
`clear:flexdatalist`, `addnew:flexdatalist`, `before:flexdatalist.data`,
`after:flexdatalist.data`, `shown:flexdatalist.results`,
`empty:flexdatalist.results`… `Flexdatalist.getInstance(input)` gives the
instance (`getValue()`, `setValue()`, `addValue()`, `search()`).

## Tips

- **Keep an id, show a name**: `valueProperty` `'id'`, `textProperty`
  `'{name}'`, `selectionRequired` `true`, and an endpoint that answers `load`.
- **A belongsToMany as tags**: `multiple` + `valueProperty` `'id'`; the form
  shows the associated entities' ids (`3,4`) and posts `['3', '4']`; turn them
  into the association's `_ids` where you save.
- **Free text with suggestions** (a city typed or chosen): no
  `valueProperty`, no `selectionRequired`.
- **Dependent field** (cities of the chosen country): `relatives` `'#f-country'`
  and `chainedRelatives` `true` disable it until the country is chosen. See the
  known issue below before relying on the server receiving the country.
- **POST requests and CSRF**: `requestType` `'post'` sends no CSRF token, so
  the `CsrfProtection` middleware refuses it. Prefer GET for searches, or add
  the token header: `'attrs' => ['data-request-headers' => json_encode(['X-CSRF-Token' => $token])]`,
  `$token` being the request's `params['_csrfToken']` (set by the middleware).
- **Known issues** (from the code):
  - `'cache' => false` has no effect (only a truthy value is read); use
    `'attrs' => ['data-cache' => false]`.
  - A single autocomplete with `valueProperty` `'*'` or an array always fails
    with `Invalid value.` (the posted JSON becomes an array, which a single
    text field refuses). Use it only with `multiple`.
  - The bundled Flexdatalist sends `relatives` as a nested object in a URL
    query (or form body), which becomes the string `[object Object]`: the
    server does not get the related values. With `requestType` `'post'` and
    `'attrs' => ['data-request-content-type' => 'json']` they arrive as JSON
    (read `php://input`). `chainedRelatives` works, it is client-side.
  - The quick-add dialog's title looks for the label inside `.form-control`
    (a 2.x class), so it is always "Add new".
