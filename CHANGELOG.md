# Changelog

Notable changes to NataPHP core. Versions follow the git tags (`vX.Y.Z`).
This file starts at 1.1.5; earlier versions are described by their commits.

## 3.13.1 (2026-12-23)

### Added

- Object storage adapters (`AwsS3`, `CloudflareR2`, `Hetzner`,
  `DigitalOceanSpaces`): `put()` stores the headers a public bucket serves:
  `cacheControl` (e.g. `public, max-age=31536000, immutable` for a
  versioned asset), `download` (Content-Disposition: `true` for
  `attachment`, `'inline'`; named `name` or the key's base name; none with
  `false`),
  `contentEncoding`, `contentLanguage`; and `storageClass`, and `onlyIfNew`
  (the storage refuses a key already stored: If-None-Match `*`, null with
  "File '…' already exists."). Without them nothing changes; the facade's
  `existingFileStrategy` is still not read by these adapters.

### Fixed

- Object storage adapters stored CSS and JavaScript as `text/plain` (that is
  what the contents are detected as): browsers refuse such a stylesheet, and
  such a script with `nosniff`. Plain text, or nothing detected, now takes
  the type of the key's extension. A `mime` given still wins.
  The extensions `mjs`, `map`, `woff2`, `avif` and `webmanifest` are known
  to `Mimetype`.
- A file name that is not ASCII went as it was in the Content-Disposition
  of presigned URLs (`url()` with `download` or `name`): it now goes
  transliterated in `filename` and whole in `filename*` (RFC 6266), and so
  in `put()` with `download`.

## 3.13.0 (2026-12-22)

### Breaking

- Catalogues are merged: every `.po`/`.mo` found adds the messages the ones
  before it lack, in this order: the app's folders, the plugin's, the core's;
  in each, the region (`pt_br/`) before its language (`por/`). Before, the
  first file found was the whole catalogue and a plugin's came before the
  app's: a message the app translates now wins over the plugin's, and a
  `pt_br` catalogue without a message shows the `por` one, not English.
- In `pt`, numbers, money and dates are formatted for Portugal
  ("1 234,50 €", "22/12/26"), through `I18n::intlLocale()`: ICU read `pt` as
  Brazil ("€ 1.234,50"). Brazilian formats come from `pt-br`. The thousands
  separator is a no-break space (U+00A0): tests comparing formatted text
  change.
- `languages.json` (JavaScript dictionaries) is an object `{code: version}`,
  not a list; `nata.min.js` reads both, an older `nata.min.js` does not read
  the new one: keep `public/nata/` in step with the core (Composer does).
- The `Locale` middleware chooses among `I18n.locales` (else the languages
  that have a folder) from the route's `language`, the query parameter
  (`query` option, off by default), the `locale` cookie, `Accept-Language`,
  then the default locale, and sends `Content-Language` (and
  `Vary: Accept-Language` when the header chose it). It did nothing
  before (its `config` option is gone). `Routing` sets the route's `language` only when it is one of
  `I18n::locales()`.
- Catalogues are no longer kept with `Nata\Cache` (config `__nata_core__`):
  they are compiled to `TMP/cache/i18n/<domain>.<lang>.php`
  (`I18n.compiledPath`), which OPcache keeps in memory.
- `Time::locale()` no longer stores the locale it read: a `Time` follows
  `I18n::locale()` until a locale is set on it.

### Added

- The core translates its own messages (validation, forms, dialogs) into
  European Portuguese (`resources/locales/por/default.po`), under the app's.
- `I18n::locales()`, `I18n::withLocale($locale, $callback)` (sets the locale
  back, even on an exception), `I18n::intlLocale()` (`I18n.intlLocales`).
- The JavaScript dictionary of a language is written to `public/i18n/` (if
  the folder exists; `I18n.javascriptPath`) whenever its catalogue is
  compiled or the file is missing, with its version in `languages.json`; the
  browser requests it as `pt.js?v=<version>`. `generate_i18n_js` is no longer
  needed after each change.
- `php bin/nata.php i18n_extract [--update]`: the messages of the PHP code
  and Smarty templates, as `.pot` files; `--update` appends the missing ones
  to each `.po` (`Nata\I18n\Extractor`).
- `Format::percent()`, `Format::currency()` in `I18n.currency` (else EUR), and
  the Smarty modifiers `number`, `currency` and `percent`.
- The JavaScript `__()`, `__n()`… take their arguments one by one too.
- Translate: `$table->translated('field', $query)`, the translated value as
  an expression to filter or sort by (`$exp->eq()`, `like()`, `in()`…,
  `order()`); locale keys of a value array in any spelling (`pt-PT`,
  `en_GB`).

### Fixed

- The `Cache` middleware keyed pages only by the `Accept-Language` language:
  a page cached in the language chosen by a cookie or a route was served to
  visitors of another language. The key is now the language the `Locale`
  middleware chose (`$request->params['_locale']`), when it comes first.
- Translate set its translation association up again on every find and save.
## 3.12.1 (2026-12-22)

### Fixed

- `__()`, `__n()`, `__x()`, `__d()` and the other translation functions take
  their arguments one by one too, as documented:
  `__('%s and %s', 'Rita', 'Rui')` passed only the first one and failed.
  A list (`__('%s and %s', ['Rita', 'Rui'])`) works as before.

## 3.12.0 (2026-12-22)

### Breaking

- Plurals follow the catalogue's `Plural-Forms` header, in PHP and in the
  JavaScript dictionaries: the header was never read, so every language
  used `n != 1` and only two forms. A catalogue whose header says
  `plural=(n > 1)` now shows the singular for 0; check the header of each
  language (European Portuguese is `n != 1`).
- A language code is resolved case- and separator-insensitively, and a
  region the catalog does not have falls back to its language: `pt-PT`,
  `pt_PT` and `PT` are `pt`, `pt_BR` is `pt-br`. They all became English.
  A code with no language at all is the default locale, not English.
- A `.po` message marked `#, fuzzy`, or with an empty `msgstr`, is not a
  translation: the source text is shown (as with a `.mo` made by `msgfmt`),
  and the JavaScript dictionary leaves it out instead of a blank.
- A plural form asked for when only the singular is translated shows the
  source plural, not the translated singular (and no warning).
- `Request::acceptLanguage()` lists the languages highest `q` first, trims
  them and leaves out `q=0`, `*` and the `q=…` parameters it returned as
  languages; with no header it returns `[]` (it was `['']`).
- `I18n::_pluralGuess()` is removed (`Nata\I18n\PluralForms` replaces it).

### Added

- `Nata\I18n\PluralForms`: a gettext plural rule, parsed (never run),
  `I18n::pluralRule($language, $domain)` and `I18n::pluralForms($header)`.
- `L10n::resolve($code)`: the catalog code of a language, locale or folder.
- Language folders named by code (`pt/`, `pt-br/`) or gettext name
  (`pt_BR/`) are read, after the ISO 639-3 one (`por/`, `pt_br/`).
- [docs/i18n.md](docs/i18n.md), the guide to translations.

### Fixed

- `__x('ctx', …)` without a translation in that context falls back to the
  message without context with a `.po` too (it did only with a `.mo`).
- `msgstr[10]` and beyond, a header value with `: ` in it, and a message
  `"0"` (`__('0')` returned null) are read.
- The `Cache` middleware keys pages by the language Accept-Language
  negotiates: a page was served in the language of the first visitor.
- `I18n::clear()` left `available()` empty for good; it also forgets the
  languages and formatters.
- A domain that had no file is looked for again (a new `.po` showed only
  after 10 days of cache), and the first request after a catalogue changed
  raised a "false to array" deprecation.
- `I18n::reverse()` looked for files on every call for a language without
  any, wrote the cache when it was disabled, and failed before the locale
  was set; `I18n::catalog($code)` failed before it too.
- `I18n::format()` gives a warning and the text, instead of a `ValueError`,
  for a message with a stray `%` or fewer arguments than it uses, and when
  ICU cannot format it.
- `available()` lists a folder that is not a language (`backup/`) no more
  (it was English).
- `generate_i18n_js` turned the translation cache off for the rest of the
  process.
- `Form\Element::languages($languages)` ignored its argument; the
  `language` element failed before the locale was set.

## 3.11.0 (2026-12-20)

### Breaking

- In `select()`, a string under a key is a column name, checked and quoted:
  `select(['author' => 'Authors.name'])`. Any other string there throws an
  `InvalidArgumentException`: it was bound as a value, so
  `'total' => 'SUM(price)'` selected the text "SUM(price)" without an error.
  The key (the alias) must be a name, and is quoted. Write an expression
  with `$query->func()`, a closure, or as one string with its alias
  (`'SUM(price) AS total'`). A number, a boolean or null under a key is
  still a bound value.
- `$query->func()` returns a builder whose methods return a new
  `FunctionExpression`: the old `QueryFunction` kept one expression that
  each call replaced, wrote its arguments and alias into the SQL as they
  were given, and took an alias argument (`sum('total', 'alias')`); use the
  key of `select()` for the alias.
- A condition whose operator is not one the ORM knows throws an
  `InvalidArgumentException`; it was read as `=` (`'a + b >' => 3` became
  `a = 3`). Write such an expression as a raw string or a closure.
- `'field IS NOT' => $value` with a value other than null is `<>`; it was
  `=`.
- `Table::delete()` returns false, and runs no `afterDelete`, when the row
  was already gone; a `beforeDelete` that returns false (or stops the
  event) cancels the delete, as `beforeSave` cancels a save.
- The `conditions` of an association apply in `matching()`,
  `notMatching()`, `innerJoinWith()` and `leftJoinWith()`, as in
  `contain()`: a query that relied on them being ignored finds fewer rows.
- VersionedHistory passes the snapshot to a JSON `snapshot` column as an
  array: it was encoded twice (NATAPHP-28). An app's own
  `EntityVersions::beforeSave` that decoded it is no longer needed.
- Translate reads the current `I18n::locale()` on every query: the first
  locale of the request was kept for every later query.

### Added

- SQL functions with `$query->func()`: `count`, `sum`, `avg`, `min`, `max`,
  `coalesce`, `concat`, `lower`, `upper`, `length`, `trim`, `substring`,
  `locate`, `round`, `abs`, `mod`, `greatest`, `least`, `now`, `dateAdd`,
  `dateSub`, `dateDiff`, `value` and `call`, usable in `select()`, in
  conditions, in `having()` and in `order()`. Arguments are columns
  (checked and quoted) or bound values, never SQL. A builder per server
  (`QueryFunction\MySql`, `QueryFunction\Sqlite`) is chosen by the platform
  of the connection, takes from Doctrine's platform what it writes per
  server, and `QueryFunction::register()` sets an application's own. See
  [docs/orm/queries.md](docs/orm/queries.md).
- `order()` takes a `FunctionExpression`: `order($func->sum('total'), 'DESC')`.
- `['NOT' => […]]` groups in conditions.
- `where()`, `andWhere()`, `orWhere()` and `having()` take a closure at the
  top level: `->where(fn($exp) => $exp->gt('price', 10))`.
- `Enum` lists: `allowEmpty` accepts `''` (a form with nothing chosen),
  `errorMessage` is the entity's error, and `getText($list, $value)` (it
  called a method that did not exist).
- Tests for the ORM: conditions, query building, save and delete with their
  events, associations, and the Enum, Translate, VersionedHistory,
  CounterCache and Tree behaviors (`tests/ORM/COVERAGE.md` lists what is
  covered).

### Fixed

- SQLite: an integer or a boolean is bound as an integer, so a comparison
  with an aggregate (`HAVING COUNT(*) > ?`) is true when it should be; it was
  bound as text, which SQLite never finds greater than a number. Other
  databases still get text (MySQL compares a text column as numbers when
  given an integer).
- Operators in lower case (`'name like'`, `'id in'`) were read as `=`.
- `UPDATE` with the table alias failed on SQLite (`UPDATE notes Notes`): it
  is written with `AS`.
- `orderByField()` used MySQL's `FIELD()`; it is a `CASE` that every
  database runs, with the same order (Translate failed on SQLite).
- `Entity::$_fillable` as a list of names (`['title', 'body']`), as its
  documentation shows, made `fill()` take nothing.
- The junction subquery of a belongsToMany `matching()` left out the
  association's `conditions` unless a builder was given.
- VersionedHistory declared a return type of `App\Model\Entity\EntityVersion`,
  a class of the application: without it every save failed. It reads the
  primary key the table declares, not `id`, and restores a snapshot that
  was encoded twice.
- Translate wrote the field name and the locales into its SQL: they are
  bound. It used `id` as the primary key, ignored the model column of a
  polymorphic translation table, and ranked a fallback language
  (`pt` for `pt-BR`) above the locale asked for.
- CounterCache did not recount the old parent of a row moved to another
  one: `save()` cleans the entity before `afterSave()`, and the old foreign
  key was read from it.
- Tree: `find('children')` did not sort by the left value when the query
  had no order, and `getLevel()` with a primary key failed.

## 3.10.0 (2026-12-19)

### Breaking

- The `color` element is a text input (`type="text"`, `data-nata-color`)
  with the core's colour picker, instead of `<input type="color">`. It can
  be empty now (it posted `#000000`), so `required` works, and a value typed
  as `F00` or `#ABC` is saved as `#ff0000` / `#aabbcc`; a stored value is
  shown the same way. Its theme class `input.color` is the input's with
  `w-36 font-mono` (it was a 5rem colour swatch): an app that set its own
  `input.color` for the swatch should change it. The browser's picker, with
  its old limits, is still there with `'attrs' => ['type' => 'color']`.

### Added

- Colour picker (`components/colorpicker.js` in `nata.form.js`): a
  saturation/brightness square, a hue strip, new and current colour, H/S/B,
  R/G/B and hexadecimal fields, the screen eyedropper where the browser has
  one, swatches, None / Cancel / OK, keyboard control. The same in every
  browser, in the top layer (above modals). Styles in `nata.form.css`, with
  CSS variables for its colours. See
  [docs/form/elements/color.md](docs/form/elements/color.md).
- `color` option `swatches`: colours offered under the picker.
- `Color::normalize($value)`: a hexadecimal colour as `#rrggbb` in
  lowercase, or null.
- Widget `color` (`Nata\Form\Widget\Color`).

### Fixed

- An empty `color` field came back as `#000000` (FORM-13).

## 3.9.0 (2026-12-19)

### Breaking

- `Table::primaryKey()` is the key the class declares in `$_primaryKey` (or
  sets with `primaryKey($key)`), or `id`. It is no longer read from the
  table's schema: a table whose primary key is not `id` must declare it,
  e.g. `protected $_primaryKey = 'code';`. Everything uses it the same way
  now: `get()`, `save()`, `delete()`, the associations (`contain`, its batch,
  `matching`, associated saves), Tree, Proximity and database sessions;
  before, the associations used a fixed `id` while `get()` used the schema's
  key. It also saves the schema's index read on every `find()`.
- A composite primary key in an association's tables throws a
  `LogicException` naming the table: associations need a one-column key.

### Added

- `Query::innerJoinWith($association, $conditions = [])` and
  `leftJoinWith()`: JOIN a belongsTo or hasOne association to filter, sort or
  select by its columns, e.g. `->innerJoinWith('Authors')->order(['Authors.name' => 'ASC'])`.
  The association is loaded from the same query (`$post->author`), with no
  second query. A polymorphic hasOne is joined by model and association name.
  A hasMany or belongsToMany throws: their JOIN repeats rows; filter with
  `matching()`, load with `contain()`.
- `matching()`, `notMatching()`, `orMatching()`, `orNotMatching()` and
  `contain()` take an entity as second argument, e.g.
  `->matching('Tags', $tag)`, as the loader already did: the signature said
  `callable` and threw a `TypeError`.
- `CLAUDE.md`: what the framework does and how it behaves where it is not
  obvious, for coding agents. An application loads it from its own
  `CLAUDE.md` with `@vendor/nataphp/core/CLAUDE.md`.
- `docs/orm/queries.md`: conditions, finders, `contain()`, `matching()` and
  its groups, `innerJoinWith()`, primary keys, polymorphic associations, and
  the differences from CakePHP.

### Fixed

- `matching(['OR' => ['Posts', 'Comments']])` (and `AND`) failed since 2.0.0
  with `Model "Authors" is not associated with "OR"`: the nested contain
  form read `OR` as an association. Groups work again, with builders, dots
  and option arrays inside them.
- `notMatching()` of a hasMany, hasOne or belongsToMany found nothing when
  any target row had a NULL foreign key (`NOT IN (…, NULL)` is never true).
- `notMatching()` of a belongsTo left out the rows whose foreign key is NULL;
  a row without an associated record is now one that does not match.
- A polymorphic hasOne loaded with `contain()` (per row and in batch) or
  filtered with `matching()` ignored `foreignAssociationName`: with `Logo`
  and `Cover` on the same `files` table, `contain(['Logo', 'Cover'])` could
  give the same file to both.
- Saving a polymorphic hasMany with `dependent` and the `compare` or
  `replace` strategy deleted the rows of the other associations of the same
  record on the same table: saving `Photos` deleted the `Docs`. The strategies
  now filter by association name and the association's `conditions`.
- `save()` of a new entity whose primary key is given (a natural key such as
  `code`) replaced it with `lastInsertId()` (`0`) on the entity.
- The runtime schema cache was keyed by table name only: two connections with
  a table of the same name read each other's columns, and `save()` dropped
  the columns the other table did not have. It is keyed by connection and
  table.

## 3.8.3 (2026-12-15)

### Fixed

- `showWhen`/`hideWhen` follow a list of radios (also the `segmented`
  widget), a list of checkboxes and a `yesno`: the condition's id is the
  list's `[role=group]` element, and its value was read as that element's
  `.value` (always empty), so the dependent field stayed hidden (or, with
  `hideWhen`, visible) whatever was picked. They now compare the checked
  values; one checkbox or toggle is its value when checked and its hidden
  input's (`0`) when not, a multiple select its selected values, and a
  condition `true`/`false` is `1`/`0`.

## 3.8.2 (2026-12-15)

### Fixed

- `nata.form.js` sets up the forms an htmx swap brings (`htmx:afterSettle`)
  without `nata.min.js` too: an upload field, masks, date pickers and the
  other components of a form that came back by htmx (e.g. with an error) were
  left as bare markup. With `nata.min.js` loaded, a swap still sets them up once.

## 3.8.1 (2026-12-12)

### Fixed

- The core's CSS injected by the scripts (`nata.form`, `nata.groups`,
  `nata.notifier`, `nata.upload`, `nata.editor`) was always requested at the
  same URL, so after an update a browser or a CDN (Cloudflare) kept the old
  file. It is now requested with `?v=<hash>`, a hash of
  `frontend/src/css/form/*.css` set by the build, which changes with any CSS
  change. The scripts themselves are included by the application: give them a
  version too (`Asset.version` or the file's date), or a cached old script
  keeps asking for the old CSS.
- The uploader injected `nata.upload.css`, not minified; it injects
  `nata.upload.min.css`.

## 3.8.0 (2026-12-11)

### Changed

- `upload`, default theme: the card is the photo itself (150×140), in the
  MaisMLS style. On hover the photo blurs, the name and size show over it and
  the actions appear as icon buttons on a frosted strip at the bottom. The
  strip is hidden with `opacity`, so Tab still reaches the buttons; it shows
  with `:focus-within` and always on touch screens (`hover: none`). The grid
  is centred, the cover badge is a pill on the card's top edge.
- New CSS variables on `.form-file-uploader`: `--upload-fit` (`cover` by
  default; `contain` shows the whole image, letterboxed, as before 3.8.0,
  for logos) and `--upload-card-radius`. `--upload-featured` is
  now `#2563eb`.
- The action buttons keep their text for screen readers (visually hidden,
  no longer `display: none`) and have it as their `title`.
- The icons (edit, cover, remove, the empty state's upload) are inline SVG,
  so the uploader no longer needs Font Awesome. The avatar theme still uses
  `fa-xmark`. An application that styled `.file-actions .fa` should target
  `.file-actions .dz-icon`.
- «Image must be in the landscape/portrait orientation.» are two whole
  messages, `Image must be in the <strong>landscape</strong> orientation.` and
  `Image must be in the <strong>portrait</strong> orientation.`, instead of one
  built by concatenation: applications must translate them in their `.po`.

## 3.7.3 (2026-12-11)

### Fixed

- `ORM\Query::count()` with a `counter()` on an aggregated query (`GROUP BY`,
  `HAVING` or `DISTINCT`): since 1.6.0 the counter got the `nata_count` wrapper
  query, where the table's alias does not exist, so the Proximity behavior's
  counter (`find('nearest')` with a radius) failed with «Unknown column
  'Sessions.latitude'». The counter counts the query itself again; the wrapper
  is only used when there is no counter, or the counter gives no number.

## 3.7.2 (2026-12-10)

### Fixed

- `upload`: a file of the record saved in another store than the element's
  (moved to `public` after the upload to a private store, by `afterMove` or by
  the application) was refused with «Store mismatch for uploaded file.», so the
  record could not be edited. It is now accepted in the store it was saved in,
  read from the element's value, never from the post alone, so a saved path
  still can not be read from another store. A new upload (`uploads/tmp/…`)
  must still be in the element's store (NATAPHP-28).

## 3.7.1 (2026-12-10)

### Fixed

- The form's own error box (`{Form->open}`, `role="alert"`) is no longer
  `hidden` while empty. It is a live region: screen readers often do not
  announce a message put in a region that was not in the accessibility tree
  before (3.7.0 made it `hidden` and the script showed it and filled it in
  one step). It is always in the page again; while empty, `nata.form.css`
  takes it out of the flow (as `nata-sr-only`), so it still takes no room. A
  theme without the core CSS does the same with
  `.nata-form-error:not(.nata-form-error--visible)`. The fields' error boxes
  keep `hidden` while empty: they are not live regions, a control's
  `aria-describedby` points to them.

## 3.7.0 (2026-12-10)

### Changed

- `Form.beforeRender` and `Form.afterRender` (the form's `beforeRender()` and
  `afterRender()`) fire with `{Form->open}` … `{Form->close}` too: before at
  the open, before anything is printed, and after at the close. They fired
  only with `$form->render()` (`{Form->render form=…}`), so a form's
  `beforeRender()` did nothing in a template that draws it field by field.
  Each fires once per render: `render()` inside an opening fires nothing.

- An empty error box takes no room: the field's (`#<id>-error`) and the
  form's own (`{Form->open}`) have the `hidden` attribute while empty, so a
  theme without the core CSS needs nothing to hide them. `nata.form.js`
  removes it when it shows a message and sets it again when the message goes
  (after the closing transition). A template of your own gets the same with
  `{if !$field.invalid} hidden{/if}` on its error box.
- The red label of an invalid field in `nata` is a theme class key,
  `invalidLabel` (`text-red-500`), no longer written in `field.tpl` and
  `horizontal.tpl`: a theme that extends `nata` can change or drop it.
- The bot trap's box has the class `nata-hp` (hidden in `nata.form.css`) and
  the theme's `botTrap` classes, besides its inline style: a page whose
  Content-Security-Policy blocks inline styles showed the trap.

### Added

- `Form::prepareRender()` and `Form::finishRender()`, which fire them (as
  the element's methods of the same name).
- A theme can belong to a plugin: `'plugin' => 'Site'` in
  `Form.themes.<name>` looks for its templates in the plugin's
  `templates/Form/<name>/` too, after the app's (which can replace them).
- Theme class keys `invalidLabel` and `botTrap`.

## 3.6.0 (2026-12-10)

### Removed (check your app)

- The bot protection value `'guests'` (also as `'enabled' => 'guests'`) and
  its option `sessionKey`. A form is either public or behind a login, so the
  protection is turned on (`true`) in the public ones; for a form used by
  both, the controller decides: `$form->botProtection(!$this->Auth->user())`.
  Giving `'guests'` or `sessionKey`, in a form or in
  `Configure 'Form.botProtection'`, throws a `FormException` that says so.
  The form no longer reads the session.

## 3.5.0 (2026-12-10)

### Added

- **Bot protection for forms, without third-party scripts**
  (`Form::botProtection()`). A protected form gets a trap field (hidden off
  screen, out of the tab order, in an `aria-hidden` box) and the signed time
  it was shown (`Nata\Form\Honeypot`, HMAC of `Security.salt`). A submission
  with the trap filled or missing, without a valid time, or sent faster than
  `minSeconds` (default 3) is caught: `isTrapped()` is true, `trapReason()`
  tells why (`filled`, `missing`, `token`, `too_fast`), and `isValid()` is
  false without an error and without validating any field, because a bot
  shown an error retries and studies the trap. The controller checks
  `isTrapped()` before `isValid()` and answers with a success message
  slightly different from the real one, saving nothing. `botSignals()`
  lists signals of a script in the request
  (`http_library`, `no_user_agent`, `no_accept_language`, `no_sec_fetch`) to
  log or to weigh, never a verdict by themselves.
  - Off by default, and turned on form by form (only public forms get
    bots): the form's `botProtection` option, `true`, `'guests'` (only while
    no one is signed in, by the session key `Auth.User`; no session is
    started for a visitor without one) or an array of options (`enabled`,
    `minSeconds`, `names`, `label`, `tokenField`, `sessionKey`, and the
    layers below). Configure `Form.botProtection` holds the app's default
    options (an array) and turns no form on.
  - Three stronger layers, each off until asked for, keeping what was spent
    in the cache configuration `cache` (default `rate_limit`; it must
    exist). Only a valid submission is spent, so a person who fixes an error
    and sends the same form again is not caught.
    - `replay`: each form shown has a signed id (`_bp`), spent by a valid
      submission, so a form shown cannot be posted many times (reason
      `replay`).
    - `pow` (`true` for 16 bits, or 1-24): a proof of work
      (`Nata\Form\ProofOfWork`). `nata.form.js` finds, in a Web Worker as
      soon as the page loads, a nonce whose SHA-256 of the challenge starts
      with that many zero bits (16 bits: about 0.1 s on a computer, under
      1 s on a phone), and holds a form sent before it is done, native,
      AJAX or htmx, and before `minSeconds` have passed (so a person whose
      form the page filled in is never too fast). A submission without it,
      a browser without JavaScript included, is caught (reason `pow`).
      Implies `replay`. The trap prints `nata.pow.min.js` (new; option
      `script`), so a page without nata.form.min.js does the work too, and
      challenges swapped in later (htmx, AJAX) are found by themselves.
    - `rateLimit` (`true` for 5 per hour, or `[hits, seconds]`): valid
      submissions per IP and form (`Nata\Cache\RateLimiter`; reason
      `rate_limit`).
  - The trap's name changes with each form shown, among `Form::BOT_TRAP_NAMES`
    (plausible names that browsers do not autofill), signed in the token, so
    a bot written for the site cannot skip a known name. It never takes the
    name of a field the form posts (`Honeypot` option `exclude`).
  - `{Form->close}` (or `{Form->all}`) prints it; a form with its own
    `<form>` markup prints `{$form->botTrap()}`. It works for AJAX submissions
    unchanged (the fields go in the `FormData`).
- `Honeypot`: options `names` (the trap's name drawn per form shown and
  signed in the token) and `requireField` (a post without the trap field is
  a bot, reason `missing`); `html()` takes the trap's `id`. Tokens without
  `names` are unchanged.

## 3.4.1 (2026-12-09)

### Removed

- The form element `htmlTag` (`Nata\Form\Element\HtmlTag`). It could not be
  loaded since 3.0 (a fatal error), so no form could use it.
  `'element' => 'htmlTag'` now throws a `FormException`: write the HTML in the
  template, between `{Form->fields names=…}` calls. An app's own `HtmlTag`
  element is still used.

## 3.4.0 (2026-12-09)

### Added

- `Entity::duplicate()`: a copy of the entity to save as a new record
  (`docs/orm/duplicate.md`). Every value is inserted, not only the changed
  ones, and the copy never takes the place of an existing row through a
  unique index. The option `associations` copies associations: by name
  (`['Pictures']`, throws when not loaded), the loaded ones (`['*']`), and
  nested ones (`'Pictures.Notes'`, `'Pictures.*'`). hasMany and hasOne records
  are duplicated, belongsToMany gets new links to the same records, belongsTo
  points to the same record. `save($copy)` saves the nested levels it copied.
- `Entity::isDuplicate()` and `Entity::duplicatedAssociations()`.

## 3.3.0 (2026-12-09)

Removes the `Form` API that 3.2 deprecated, and two options nobody should
need. Each removal fails loudly, with a `FormException` that says what to use
instead.

### Removed (check your app)

- `Form::translate()`, `allow()`, `deny()` and `flattenData()`, and the
  argument of `isValid()`. They had no effect.
- The `startup()` hook. A form that still defines it throws: move the code to
  `initialize()`.
- The form options `flattenData`, `duplicate`, `translate`, `elements`,
  `fieldsets`, `groups` and `buttons`. A form given one of them (with a
  non-empty value) throws.
- `duplicate`: copy the record in the controller before giving it to the form:
  `$entity->unsetProperty('id'); $entity->isNew(true);`.
- `add('name', [list of elements])` throws: use `addGroup()`.

### Changed (check your app)

- A `readOnly` element never writes to the entity. It shows the entity's
  value and ignores the request; on a new record its `value` is no longer
  set on the entity. Set values that come from the server in the controller.
  `disabled` keeps its behaviour. `staticText` and `htmlTag` are read-only,
  so they never write either.

## 3.2.0 (2026-12-09)

A review of the `Form` API (`docs/proposals/form-api-review.md`), with tests
for every element and for the form's contract (`tests/Form/`).

### Changed (check your app)

- **Form fieldsets were removed.** Grouping fields is the template's job:
  write the `<fieldset>` around `{Form->fields names=…}` (see
  `docs/form/form.md#grouping-fields`). `addFieldset()`, `fieldsets()`,
  `{Form->fieldset}`, `{Form->render fieldset=…}` and `{Form->get fieldset=…}`
  throw a `FormException` saying so; `{Form->open|close fieldset=…}` (2.x)
  still write a bare tag. The form's JSON has no `fieldsets` key. A wizard
  step now gets `has-error` from the page (its `<fieldset>` has a field in
  error), and the wizard CSS no longer hides a list of options' own
  `<fieldset>` inside a step.
- **`add('name', [config])` adds the element** (or the button), like
  `add(['name' => …])`. It used to add a group. `add('name', [list of
  elements])` still adds a group, with a deprecation notice.
- **A form is valid only when nothing in it has an error.** An error set in
  `afterValidation()` or later in the controller (`invalidate()`, an
  element's `error()`, the new `$form->error()`) makes `isValid()` false; there
  is no need for `$event->data('valid', false)` any more (it still works).
- **`_csrfToken` and `___timestamp` are not set on the entity** any more
  (`Form::TECHNICAL_FIELDS`).

### Added

- **`$form->error($message)`**: an error of the whole form, not of a field.
  It makes the form invalid, goes in the JSON as `form.error`, and
  `{Form->open}` shows it in a box at the top of the form
  (`[data-nata-form-error]`, theme class key `formError`), which the script
  fills after an AJAX submission. A post with files and no `allowFiles` is
  now refused with this message instead of none.
- **`invalidate()` at any level**: an element of a group row
  (`items.2.qty`); an unknown field throws `InvalidArgumentException`.
- `addElement()`, `addGroup()` and `addButton()` return what they added.
- `Renderer::template($name)`: the path of a template of the current theme.

### Fixed

- Options given as `false` were ignored (`'ajax' => false`, `'clear' => false`,
  `'disable' => false`).
- A setter called after the `<form>` attributes were built (always for an
  edit form) did not change the tag: `ajax()`, `action()`, `method()`,
  `disable()`, `allowFiles()`, `confirmPageLeave()`.
- `isValid()` said true while the JSON said `isValid: false` after a late
  error.
- `$this->Form->get()` twice with the same options threw; it now returns the
  same form (other options still throw).
- `render()` of a form with fieldsets left out the form's own fields, the
  `_csrfToken` among them.

### Deprecated (`E_USER_DEPRECATED`, removed in 4.0)

`Form::translate()`, `allow()`, `deny()` (no effect), the callback of
`isValid($callback)` (never called), an overridden `startup()` (use
`initialize()`), and the form options `elements`, `fieldsets`, `groups` and
`buttons` (no effect).

### Performance

- A select renders its options about twice as fast (a select of 50 options:
  300 → 150 µs; a 30-field form: 7.9 → 7.1 ms). The HTML is unchanged.

## 3.1.4 (2026-12-08)

### Fixed

- **An AJAX form ignored the button's `formaction`, `formmethod` and
  `formtarget`**: it was always sent to the form's `action` and `method`,
  so "Save draft" and "Publish" did the same, a button outside the form
  (`form="id"`) sent to the form's URL, and "Preview" with
  `formtarget="_blank"` opened nothing. The pressed button's `formaction`
  and `formmethod` now win (`formmethod="get"` sends the fields in the query
  string, where before fetch() refused the body), and a button with a
  `formtarget` other than `_self`, or with `data-nata-no-ajax`, is submitted
  natively, without AJAX. The pressed button is now also known when the form
  is submitted with Enter or by a `<button>` without `type`.

## 3.1.3 (2026-12-08)

### Fixed

- **"(optional)" on a checkbox of one option**: written without
  `'multiple' => false` (the usual yes/no box), it posts a list and is drawn
  as a group, so the theme's `optionalCue` was shown, though unchecked is an
  answer ("no"). A checkbox of one option has no optional cue, as a list, a
  switch or in a fieldset; a list of two or more still has it.

## 3.1.2 (2026-12-08)

### Fixed

- **A text label next to `label.*` keys was lost**, or the keys were: the
  configuration's dotted keys are expanded (`'label.text'`,
  `'attrs.class'`), and `'label' => 'Name', 'label.suffix' => '(optional)'`
  kept only the suffix (or, in the other order, only the text). A `label`
  given as a text, `false` or a Closure next to `label.*` keys is now its
  text, in any order; a `label.*` key wins over the same key of a `label`
  array; a Label object with `label.*` keys throws.

## 3.1.1 (2026-12-08)

### Changed

- **A label's suffix and the "(optional)" cue are subtler**: normal weight
  and opacity 0.75 (`nata.form.css`, `--nata-label-muted` to change it; 0.75
  keeps a dark grey label above 4.5:1 on white). The core themes' `optional`
  classes are now empty (they faded it a second time); the prefix keeps the
  label's colour, as it is often part of the name ("1.").

## 3.1.0 (2026-12-08)

### Added

- **`Nata\Form\Label`: the label of an element is an object.**
  `$element->label()` always gives one (`(string)` gives its text), so
  `$element->label()->text(__('Name'))->suffix('(€)')` works on any element.
  The `label` option takes a text, `false`, a Closure that gives the text, an
  array of the Label's options, or a Label made elsewhere (injected as is).
  It has `text`, `prefix`, `suffix`, `required` (show the cue or not, whatever
  the rules), `cue`, `optional`, `hidden` (screen readers only), `tooltip`,
  `id` and `class`. The tag stays the renderer's, from the control.
- **"(optional)" on the fields that are not required**, per theme:
  `'optionalCue' => true` (or a text); not on a lone checkbox or switch. A
  label can have its own (`'optional' => '(if any)'`) or none (`false`).

### Changed

- **`$element->label()` returns a Label, not a string.** `echo`, `(string)`,
  string concatenation and `sprintf` still give the text, but a Label is an
  object: `$element->label() === null`, `is_string(...)`, `?:` and a Smarty
  `{if $element->label()}` no longer tell whether there is a text; use
  `$element->label()->isEmpty()`. `tooltip()` and `requiredLabelCue()` on the
  element are now the Label's.
- **The tooltip of a field is the core's own, with no CSS framework.** The
  nata theme drew it with Tailwind classes and the daisyui theme with
  daisyUI's `tooltip`; both now use `$field.tooltipHtml`: a `<button>` with
  an info icon and a bubble with `role="tooltip"`, styled by `nata.form.css`
  and driven by `nata.form.js` (`nata.form.tooltip`). It shows on hover and
  focus, opens and closes on click or tap (touch screens), closes with
  Escape and can be hovered (WCAG 1.4.13), and turns below or to a side to
  fit the screen. Colours by `--nata-tooltip-bg` and `--nata-tooltip-color`;
  theme class keys `tooltip.button` and `tooltip.bubble`.
- **The tooltip describes the control**: its bubble's id is in the control's
  `aria-describedby`, so a screen reader reads it with the field (it was only
  the `aria-label` of a focusable `<span>`).
- **The label and the tooltip button are in a head** (`<div
  class="nata-field-head">`, theme key `head`): a button inside a `<label>` is
  invalid HTML and its click went to the control. In a `<legend>` the button
  stays inside. In the nata theme the label's bottom margin moved to `head`.
  **App templates** that wrote `$field.tooltip` themselves still work; to use
  the core's tooltip, put `{$field.tooltipHtml}` next to the label.

### Fixed

- **A field without a label (or with the label as placeholder) lost its
  tooltip**: the templates drew it only inside the label. It gets the head
  with the button alone.

## 3.0.2 (2026-12-08)

### Added

- **Date, datetime and time as the browser's own inputs.** A theme with
  `'datePicker' => false` (or an element with `'datePicker' => false`; `true`
  brings the picker back for one field) renders `type="date"`,
  `"datetime-local"` and `"time"` without the JavaScript picker: no
  `form-datetimepicker` class, no `data-*` of the picker, and the value, `min`
  and `max` in the format the browser shows (`Y-m-d`, `Y-m-d\TH:i`, `H:i`).
  `dateFormat` stays the format of the app (`value()`, the model); what the
  browser posts is read as before. The element knows the theme it is rendered
  with (`Element::renderTheme()`).

### Fixed

- **`minDate`/`maxDate` were ignored**: the picker's `data-min-date` and
  `data-max-date` came out as today. They are the dates given (`min`/`max`
  when there is none; today with `disabledPast`/`disabledFuture`).
- **A time field had a stray `format="H:i"` attribute** in the markup.

## 3.0.1 (2026-12-08)

### Fixed

- **Security: a password is never written back into the page.** A refused
  native form (no AJAX: a login without JavaScript) showed the typed
  password in `value="…"`; 2.x did too, unless the theme's template removed
  it, and in 3.0 the theme no longer writes the control. The password widget
  never writes a value (submitted or of the model), and the form's JSON
  (`toArray()`) has no password either.
- **A field with only a maximum length and no counter** (the theme turned it
  off, a translated field) got no hint at all: it gets the sentence
  "Maximum length of %d characters" again. `'description' => false` still
  hides it, and a theme with `'lengthHint' => false` leaves out every
  automatic sentence of the length rules (a generous technical limit needs
  none), without touching the counter or the app's descriptions.
- **The show-password button works without the app's JavaScript and CSS:**
  the core had no script for it (it only worked with the app's), and its
  icons needed Tailwind classes the app may not build. The form scripts now
  show and hide the password (`aria-pressed`, the label follows), the icons
  are sized by their attributes and switched with `hidden`, and the wrapper's
  `relative` is the theme key `password.group`. `'show' => false` leaves the
  button out.
- A select that is not `multiple` no longer starts with the
  `<optgroup disabled hidden>` (it is for iOS multiple selects only).

## 3.0.0 (2026-12-08)

The form builder is rewritten: the form (validation) no longer knows the
design. Controls are written in PHP (widgets), the theme gives their classes
and the Smarty templates around them, and the template chooses the theme,
layout and classes. See `src/Form/README.md`.

### Breaking

- **Removed the `bootstrap`, `bootstrap4` and `bootstrap5` themes**, and the
  2.x element templates (`templates/Form/<theme>/element/*.tpl`,
  `default.tpl`). A theme is now a class map (`Configure 'Form.themes.<name>'`,
  extending `nata` by default) plus `field.tpl`, `horizontal.tpl`, `row.tpl`,
  `group.tpl`, `fieldset.tpl` and, optionally, `widget/<name>.tpl`.
- **Removed options throw a `FormException` with the replacement:** `theme`,
  `template`, `columnSize` and `labelAsPlaceholder` on elements and forms, and
  `Form::theme()`, `layout()`, `columnSize()`, `labelAsPlaceholder()`. The
  theme is `Configure 'Form.theme'` or `{Form->open theme=…}`; the label as
  placeholder is the render option `label='placeholder'`.
- **No default classes on the elements** (`form-control` and the like): the
  theme's classes are added when rendering. The FontAwesome icons prepended to
  date, datetime, month and time inputs are gone.
- **A row with one field has no row wrapper** (`row.tpl` is used from two
  fields up); `row.tpl` receives `$fields` (HTML), `$count` and `$class`.
- **The theme templates receive `$field`** (escaped texts, ids, classes and
  `$field.control`) instead of the element; app templates that extended the
  2.x `default.tpl` with `{block}` must be rewritten.
- **The JSON response of a submitted form only goes to AJAX requests**
  (`X-Requested-With: XMLHttpRequest` or `Accept: application/json`); a
  native submit gets the page, with the errors in it.
- **A field with only a maximum length shows a counter (`37/100`) instead of
  the sentence "Maximum of 100 characters".** The sentence stays for an exact
  length, a minimum and a range. `'description' => false` hides it; a theme
  turns the counter off with `'counter' => false`.
- **An element type validates in `_validate($value): ?string`** (the error,
  or null when valid) instead of `_valid($data): bool`, and changes nothing:
  a value conversion goes in `_parseValue()` (UI to model, before the
  validation) and `_formatValue()` (model to UI). An element that still has
  `_valid()` throws a `FormException`, so its validation is never skipped
  without notice.
- **The date format of date, datetime, time and month is `dateFormat`**
  (`dateFormat()`); `'format' => 'd/m/Y'` throws a `FormException` naming it.
  `format` is now the callback below.
- **Stricter validation** (the form is the app's gatekeeper):
  - a field of one value (date, number, decimal, location, radio, select
    without `multiple`…) posted as an array is an error ("Invalid value.");
    `number`, `decimal` and `fiscalId` take one value even with `multiple`;
  - `range` checks it is a number between `min` and `max` (0 and 100 when not
    set, as the browser's); a `min` of 0 is kept;
  - `location` needs exactly two numbers, a latitude from -90 to 90 and a
    longitude from -180 to 180;
  - `week` is an ISO week (`2026-W49`), week 53 only in years with one;
  - `rating` is a number from 0 to 5, whole with `fullStar`.

### Added

- **View helper:** `{Form->field}`, `control`, `label`, `error`, `fields`,
  `group`, `fieldset`, `buttons`, `button`, `element`, with render options
  (`class`, `replace_class`, `attrs`, `label`, `description`, `placeholder`,
  `layout`, `field_class`, `widget`, `widget_options`, `show_required`,
  `theme`) that apply to that render only and never change the element.
  `attrs=['maxlength' => false]` removes an attribute.
- **Constraint attributes from the rules:** `required`, `minlength`,
  `maxlength`, `min`, `max`, `step` and `pattern` (only for a regular
  expression the browser reads the same way). A theme can leave one out
  (`'constraints' => ['maxlength' => false]`). `<form>` keeps `novalidate`.
- **Accessibility:** `aria-describedby` (description and error),
  `aria-invalid`, `aria-labelledby` for controls that are not labelable; lists
  of checkboxes and radios are a `role="group"` (or a `<fieldset>`, per
  theme), without `required` on each checkbox.
- Element options `widget`, `widgetOptions` and `showRequired`.
- **Live validation** (`'liveValidate' => true` on a form or an element): a
  field is checked with the server when it changes. The whole form is posted
  to its action with `_validate_field=<name>`; the action runs as on a
  submit, `$form->isValid()` validates only that field and returns false,
  and the JSON has that element only. `$form->validateField()` tells an
  action it is such a request. Not a middleware: the form needs the
  controller's context (data, options, permissions).
- The form scripts set and clear `aria-invalid` with the error.
- **`parse` and `format`** (element options and methods, callables): `parse`
  turns the submitted value into the model's before the validation, which
  checks what it returns; `format` turns the model's value into the UI's. A
  value the validation refuses is shown again as typed. They run after the
  element type's own (`_parseValue()`, `_formatValue()`): Url adds http://,
  Number reads the locale's separators, Phone takes out the spaces, Email
  with `host` adds and takes off the host, Date reads a localized date,
  Datetime makes a `Time`, Time and Date are shown in their format,
  Autocomplete reads and writes its JSON or CSV. These were done in
  `_valid()`, `initialize()`, `beforeRender()` and `getValueOutput()`.
- **Switches and segmented controls:** `'widget' => 'toggle'` on a yes/no
  (a radio of two options) is one switch, named by the field's label, that
  sends "no" when off; `'widget' => 'segmented'` draws radios side by side as
  buttons (still radios: no JavaScript, keyboard and screen readers as
  radios). Theme keys `segmented`, `segmented.option`, `segmented.input`; the
  `nata` theme's `toggle` is now a switch (it was drawn as a checkbox).
- **Character counter** (`<span data-nata-counter-for>`, updated by the form
  scripts as the user types; `aria-describedby` points to it), with the
  theme classes `counter` and `counter.limit`.
- Rendering is about 15× faster (one Smarty for every field instead of one
  View per element): a 30-field form went from ~49 ms to ~3.3 ms.

### Fixed

- **NATAPHP-26:** what the helper remembers belongs to each `{Form->open}` …
  `{Form->close}`: two forms of a page with a hidden field of the same name
  both get it, and the same form opened twice gets its hidden fields twice.
- **The CSRF token goes into every POST form**, AJAX or not (it was left out
  of AJAX forms, and only the first form of a controller got it). It is
  read-only: its value never comes from the request, so a non-AJAX form
  refused once and shown again no longer comes out with an empty token (the
  second submit got 403).
- `{Form->open}` no longer changes the form's attributes.
- A group row without title no longer raises a deprecation (`strpos(null)`).
- **A value a user can post never throws (a 500).** An array posted to a
  date, datetime, time, month, decimal, fiscal ID or location field threw a
  `TypeError`; a nested array posted to a select, radio or checkbox threw a
  `RuntimeException`. They are now validation errors.
- `email` with `multiple` rejected every valid list.
- A number with the separators of pt (`1.234,5`) was read twice and saved as
  12345.
- A datetime's `_valid()` set the value twice (the second undid the UTC of
  the first).
- `2026-02-30` passed a date field as 2 March.
- `url` rejected a host that starts with "http" (`httpbin.org`): the scheme
  is now detected as such, not by the text "http".
- **A localized date is the date of the user's locale:** `08/12/2026` passed
  the validation as 8 December (pt) and was then checked against
  `minDate`/`maxDate` and saved as 12 August. The date is now saved in the
  element's format (`2026-12-08`).
- `LocalizedDateParser` reads strictly and the whole input: `13/12/2026` in
  en_US is no longer 12 January 2027, `08/12/2026 14:30` keeps its time, a
  numeric date never falls back to the English (month first) order, and the
  locale's own numeric format (M/d/y in en_US) comes before the d/m fallback.
- The sentence of a field with a minimum and a maximum length ("Minimum of
  %d and maximum of %d characters") was never shown.

### Deprecated

- `{Form->render field=…}`, `fields=`, `group=`, `fieldset=`, `button=`,
  `types=` and `add_class=` still work (as `field`, `fields`, `group`,
  `fieldset`, `buttons` and `class`) and raise `E_USER_DEPRECATED` once per
  template. `{Form->render form=…}` alone (the whole form) is not deprecated.

## 2.2.3 (2026-12-07)

### Fixed

- **An option with the value `''` is no longer dropped.** `'' => 'Nobody'`
  in `options` never reached the field (in a group either): the browser
  selected the first real option and the form saved it, e.g. a field with no
  one in charge was saved with the first account. The option is now rendered
  and is the selected one while the field has no value (`0` is a value).
  When a select also has a `placeholder`, the explicit empty option takes its
  place, so there is only one. Apps that worked around it with `placeholder`
  can go back to the empty option.

## 2.2.2 (2026-12-07)

### Fixed

- **Images upload from the editor on a page without `<html data-base-url>`.**
  `router.base()` returned `undefined` without the attribute, and
  `router.url()` failed with "can't access property 'replace'": the editor
  showed it instead of uploading (the presign request is built with
  `router.url()`). The app is now taken to be at the root; the console still
  warns that the attribute is missing. An empty `data-base-url` (an app at the
  root) is no longer warned about.

## 2.2.1 (2026-12-07)

### Fixed

- **`FileStorage::store('local')` works without configuration.** Without an
  entry in `Filesystem.storage.stores` it read `$config['adapter']` from null
  (a warning, then "Adapter not supported"). It is now the Local adapter with
  its defaults; an entry without `adapter` (only `root`, for example) is
  Local too. Any other store without an adapter gets "Store … has no adapter."
- **The default store is "local" when `Filesystem.storage.defaultStore` is
  not set**, as the Upload controller and element already assumed.
  `getStoreName('__default__')` returned null from a function that returns a
  string (TypeError).

## 2.2.0 (2026-12-07)

### Added

- **Configurable toolbar for the `editor` element.** With `'toolbar'`, the
  editor gets Nata's toolbar instead of Quill's fixed one:

  ```php
  'toolbar' => [
      'headings' => [2 => __('Title'), 3 => __('Subtitle')],
      'buttons' => ['bold', 'italic', '|', 'link', 'bullet', 'ordered', 'blockquote', 'image'],
  ]
  ```

  Buttons: `bold`, `italic`, `underline`, `strike`, `link`, `bullet`,
  `ordered`, `blockquote`, `code-block`, `image`, `clean`; `|` is a separator.
  Optional keys: `paragraph` (label of normal text, default "Paragraph"),
  `label` (the toolbar's name, default "Text formatting") and `classes`
  (extra classes for `toolbar`, `group`, `button`, `select`, `label`,
  `separator`, `status`, `dialog`...). Without `'toolbar'` the editor is as
  before.
  - Accessible: `role="toolbar"` with a name and one tab stop (arrow keys,
    Home and End move between the controls); buttons of at least 40×40 px with
    `aria-label`, `aria-pressed` and a visible focus; a labelled select for
    the paragraph style. The texts go through the page's gettext
    (`public/i18n`), so an app translates them in its `default.po`.
  - The text area (also with Quill's toolbar) is tied to the field: the label
    names it (`aria-labelledby`, and a click on the label focuses it), it has
    `role="textbox"` and `aria-multiline`, and it follows the textarea's
    `aria-describedby`, `aria-invalid`, `required` and `disabled`.
  - Quill keeps only the formats of the toolbar, so pasted text loses the
    others; a heading level that is not in the toolbar (a pasted `<h1>`)
    becomes the nearest one that is.
  - Links are asked in a dialog; an address without `https://` is accepted
    and `javascript:` is not.
  - The `image` button (and an image dropped or pasted into the text) uploads
    like the `upload` element: the field's upload token (rules in `'image'`:
    `store`, `accept`, `maxSize`, `max`, by default jpg, png, gif and webp, 20
    images), then asks the image's alternative text. On a valid submission
    the element checks each uploaded image (in `uploads/tmp/`, the field's
    store, an image of an accepted type and size), moves it to `uploads/` and
    sets its `src` to the file's URL.
  - The default look (`nata.editor.min.css`, loaded by the editor before the
    page's stylesheets) has no specificity (`:where()`), so a form theme
    restyles it without `!important`.

### Fixed

- `Request::acceptLanguage()` no longer raises a deprecation warning for a
  request without `Accept-Language` (bots, cron): it passed `null` to
  `preg_split()`.
## 2.1.6 (2026-12-07)

### Added

- **Upload fields work with a Local store.** `Local::presignedFormUploadUrl()`
  threw, so the presign endpoint answered 503 and the Upload element, which
  only takes presigned uploads, could not upload to the local disk. It now
  follows the same flow as S3 and R2: the presign endpoint returns a URL, and
  the browser PUTs the raw file to it. The URL is an address of the
  application (`uploadUrl` in the store's config, default
  `/upload/presigned-put`), handled by `Upload::presignedPut()`. Its query (store,
  key, mime type, expiry and the field's maximum size) is signed with
  `Security.salt`. A changed or expired URL gets 403, a bigger file gets 413,
  and a PUT to the same URL replaces the file, as in S3. `CsrfProtection`
  skips this request: the signature is the authorization, and the browser
  sends the same request it sends to S3, without the CSRF header. No change
  to the JavaScript.

### Fixed

- `Local::put()` no longer fails on an empty file (`file_put_contents()`
  returned 0).

## 2.1.5 (2026-12-07)

### Fixed

- **A POST, PUT, PATCH or DELETE without a body no longer raises a
  deprecation warning.** With no `Content-Type`, `Request` passed `null` to
  `strpos()` ("Passing null to parameter #1 ($haystack)").
- `Request` no longer warns about an undefined `$baseUrl` when the `App`
  config does not have `baseUrl`.

## 2.1.4 (2026-12-07)

### Fixed

- **`Session\Database` and `Session\Cache` no longer raise a deprecation
  warning when loaded.** Their `gc()` declared `bool`, where
  `SessionHandlerInterface::gc()` returns `int|false`. It now returns the number
  of sessions removed: `Database` counts the deleted rows (0 when the call does
  not collect, `false` when the delete fails); `Cache` returns 0, because the
  cache does not say how many it removed.

## 2.1.3 (2026-12-06)

### Fixed

- **No deprecation warnings on PHP 8.4.**
  - 191 parameters with a `null` default and a type that did not allow it
    (`Table::schema()`, `Query::contain()`, `Entity::isNew()`, the
    associations, the views, `I18n`…) now say so: `?Type` or `Type|null`.
    Nothing changes in behaviour, and subclasses that keep `Type $x = null`
    stay compatible.
  - `Error\Handler` no longer uses `E_STRICT` (PHP 8 never raises it) or
    `trigger_error(..., E_USER_ERROR)`: when the error renderer itself fails,
    it calls the configured error handler and stops, as before.
  - `Email\AddressCollection` passes `str_getcsv()` its escape character.

## 2.1.2 (2026-12-06)

### Fixed

- **Upload previews keep the image's proportions.** Dropzone 5 draws the
  thumbnail through an old iOS fix that reads the alpha of the image's left
  edge: on a PNG with a transparent background (a logo) it stretched the
  picture vertically, so a square logo came out tall and cut off. The preview
  now shows the picked file itself, and the default theme fits it whole
  (`object-fit: contain`, it was `cover`), so a wide photo is no longer
  cropped to a square.

## 2.1.1 (2026-12-06)

### Security

- **PHPMailer 7.4.1 or later** (`^7.4.1`, it was `^7.0.2`). Versions before
  7.4.0 have header injection (Priority, the type of MIME parts, the DKIM
  properties), address injection with SMTPUTF8 and punycoded IDN
  addresses, data read after STARTTLS, a ReDoS in `html2text()` and
  unescaped backslashes in attachment names.

## 2.1.0 (2026-12-06)

The salt from the .env (and refused when weak), and upload fields with a token.

### Features

- **`Security.salt` comes from `SECURITY_SALT` in the `.env`.** The app's
  bootstrap no longer needs to set it. Its `Configure::write('Security', [...])`
  replaces the whole array, so the salt is written again after the bootstrap
  when it is empty. A salt the bootstrap sets is kept. `APP_SECURITY_SALT`,
  the skeleton's old name, still works but is deprecated.
- **Upload fields carry a token; the form decides who may upload.** The
  presign endpoint asked the app (the Auth component or
  `Filesystem.presign.authorize`) and trusted the store the browser sent.
  Now the form's Upload element issues a token when it is rendered
  (`data-upload-token`, sent by the uploader with every file):
  `<UUIDv7>.<the field's rules>.<HMAC>`, signed with `Security.salt` and
  tied to the browser's CSRF token. Nothing is stored. The endpoint checks
  the signature and the age (the UUIDv7's time, `Filesystem.uploadToken.expires`,
  default 2 hours), takes the store from the token, and refuses a file
  whose declared type or size does not fit the field. It gives a few URLs
  per file the field allows (`Filesystem.uploadToken.presignsPerFile`,
  default 3, for replacing and retrying), counted in the cache. Whoever may
  see the form may upload to it, with or without a login. The Upload
  element still checks the stored file when the form is submitted. A
  request without a token (a page rendered before 2.1, custom JavaScript)
  is decided by the app as before. That path is deprecated.
- **Presigned upload URLs last 10 minutes** (`Filesystem.presign.expires`),
  not an hour: the browser uses them right away. The AWS SDK leaves
  Content-Type and Content-Length out of a presigned URL's signature, so
  the store does not enforce them. The endpoint and the submit do.
- A store that cannot take uploads from the browser (Local) now says so
  (`FileStorageException`) instead of a call to an undefined method.

### Security

- **The app does not run with a weak salt.** After the bootstrap, a salt that
  is empty or a known public value (the placeholders `__SALT__`, `changeme`,
  `change-me-in-env`, `changeme-use-a-random-string`, and CakePHP's default)
  throws a `RuntimeException` with `debug` off and is a warning with `debug`
  on. Anyone who knows the salt can forge what is signed with it: honeypot
  tokens, encrypted cookies, `Security::hash()` and HMACs. **Before
  upgrading, check that every server's `.env` has a `SECURITY_SALT`**
  (`php -r "echo bin2hex(random_bytes(32));"`). The console and the crons
  read the salt from the `.env` too, but do not stop.

## 2.0.0 (2026-12-06)

Bugs found in the apps (NATAPHP-10 to 24), and CSRF moved to a middleware.

### Breaking changes

- **`Controller::initialize()` was removed (NATAPHP-18).** It was never
  called, so what apps put there (loading Csrf, layouts, view vars) did
  not run. A controller that still has an `initialize()` method now throws
  a `LogicException` when it is built, naming the class. Move its code to
  `beforeFilter()` (or to the constructor, after `parent::__construct()`).
- **The Csrf component was removed; use the `CsrfProtection` middleware.**
  The component validated in its `startup`, so it protected only when it
  was loaded before that event, and every app ended up loading it in a
  different place. The middleware checks every request that is not GET,
  HEAD or OPTIONS before the controller runs, with the same cookie
  (`csrfToken`), form field (`_csrfToken`), `X-CSRF-Token` header and
  options (`cookieName`, `expiry`, `secure`, `httpOnly`, `sameSite`,
  `field`). Add it to `Application::middleware()` after `Routing` (and
  `CheckMaintenanceMode`, if used); the
  `skip` option (`callable(Request): bool`) leaves out webhooks, APIs and
  public pages that should not get the cookie:

  ```php
  $middlewareQueue->add(new Routing(['configDir' => $this->_configDir]));
  $middlewareQueue->add(new CsrfProtection([
      'skip' => fn (Request $request) => $request->params['controller'] === 'Webhooks',
  ]));
  ```

  The token is still in `$request->params['_csrfToken']`. Without the
  middleware, the Form component and the upload presign endpoint check the
  request themselves with the default options; a request the app skipped
  gets no form field and no check. `loadComponent('Csrf')` now fails
  (MissingComponentException).

### Changes in behaviour

- **The association option `order` sorts.** `hasMany('Dishes', ['order'
  => [...]])` was accepted and ignored; only `sort` worked. It is now a
  synonym of `sort` (`sort` wins when both are given). Apps that wrote
  `order` get their rows in that order from now on.
- **`contain()` with a nested array loads the inner associations.**
  `contain(['Dishes' => ['DishPortions']])` loaded the dishes and read
  `['DishPortions']` as options, so the portions were missing without an
  error. It now means the same as `['Dishes', 'Dishes.DishPortions']`. In
  the array of an association, a list entry or a key starting with a
  capital letter is an association; the other keys are its options.
  Queries that used the nested form now load (and query) those
  associations.
- **A `beforeSave` that returns `false`, or stops the event, cancels the
  save**, and `save()` returns `false`. The return value was ignored.

### Fixes

- Reading a request header outside Apache (the CLI: tests, console
  commands) was a fatal error: `apache_request_headers()` does not exist
  there. The headers now come from `$_SERVER` when it is missing.
- The base `View` searches a plugin's templates in the same order as the
  Smarty view (the app's `templates/plugin/{Plugin}/` folder, then the
  plugin, then the app): an app's `layout.tpl` hid the plugin's
  (NATAPHP-10).
- A non-AJAX form in a controller without the Csrf component was a fatal
  error: the Form component called `Csrf->validate()`, which did not
  exist. `validate()` now does what `startup()` does, once per request
  (NATAPHP-11).
- The uploader bundle works without `nata.min.js`: it parses its data
  attributes itself (`data-disabled="false"` was true, so every uploader
  started disabled) and fills the placeholders of its texts when the
  gettext helpers are missing (NATAPHP-15).
- The presign endpoint asked the Auth component, so an app without it
  could not upload. The app can decide with a callable in
  `Filesystem.presign.authorize` (it gets the controller), or replace
  `Upload::_isAuthorized()`; without either and without Auth the upload
  is refused (NATAPHP-16).
- `bin/cron.php` failed at once in the apps: it included
  `config/core.inc.php`, which they do not have. The cron dispatcher now
  boots like the console (the `.env`, the same defaults, `local.inc.php`
  if present, `bootstrap.inc.php`, the Composer plugins); an app with a
  `core.inc.php` still has it read (NATAPHP-17).
- `{Form->open class=...}` adds the classes to the form's instead of
  replacing them: `nata form-ajax` was lost and the form was submitted
  natively, without its token (NATAPHP-19).
- An error set on an element after `isValid()` reaches the form's JSON,
  and the form is no longer valid; `Form::invalidate($field, $message)`
  does it in one call (NATAPHP-20).
- The views of the form elements, fieldsets and groups check for changed
  templates in development, as the other views: an edited element
  template kept its old compiled version (NATAPHP-21).
- The cached translations of a domain are read again when their `.po` or
  `.mo` file changes or is gone (NATAPHP-22).
- `updateAll()` encodes arrays and objects in JSON columns, as `save()`
  does (a string is left alone). `find()` can decode them with
  `$table->decodeJson(true)` (or `protected $_decodeJson = true`); it is
  off by default because the apps decode the strings themselves
  (NATAPHP-23).
- `Collection` (and so `ResultSet`) implements `Countable`: `count($result)`
  was a TypeError (NATAPHP-24).

## 1.8.0 (2026-12-05)

### Features

- **The installation is set up in the `.env`; `config/local.inc.php` is no
  longer needed.** These variables set configuration values:
  `APP_DEBUG` (`debug`), `APP_DEVELOPMENT` (`development`), `DB_CONFIG`
  (`Database.config`) and `DB_TEST_NAME` (`Database.testName`). Booleans
  take `true`/`false`, `1`/`0`, `on`/`off`, `yes`/`no`. A variable that is
  missing or empty changes nothing, and `config/local.inc.php`, if the app
  has one, is still read afterwards and wins, so existing apps behave as
  before. Note that `APP_DEBUG=true` in a `.env` without a `local.inc.php`
  now turns debug on (it was ignored).
- **New debug error page.** With `debug` on, the error page now shows the
  exception and its causes; each frame of the stack with its code, the
  function and its arguments (app frames first, framework and vendor
  frames behind a switch); the SQL and parameters of a database error;
  the request (headers, query, body, cookies, files), the route, the
  session and the environment. A button copies everything as plain text.
  The page uses the NataPHP colours, has light and dark modes, and loads
  nothing from outside (it used Bootstrap and jQuery from a CDN). Values
  whose name looks secret (passwords, tokens, keys, cookies, the
  `Authorization` header...) are masked. Child templates keep the
  `heading`, `error`, `solution` and `footer` blocks, and the production
  pages, the app's own error templates and JSON errors do not change. The
  data comes from the new `Nata\Error\DebugReport` class.

### Fixes

- The debug page for a missing template failed to render (it used
  `print_r()`, which Smarty 5 does not allow), so the generic page was
  shown in its place.

## 1.7.0 (2026-12-05)

### Breaking

- **Select, Radio, Checkbox and Year accept only the values of their
  options.** Any posted value was valid, also one the form does not offer;
  now it is the error "Choose one of the options." (Year: a year between
  `start` and `end`). For options that change in the browser (filled by
  JavaScript), set `'onlyOptions' => false` on the element. Elements whose
  options are loaded only when rendering (Gender, Yesno) are not checked.
- **An array posted to a field of one value is an error.** `name[]=x` on a
  text, textarea, email, url, password or search field was saved as an array
  or, with `length`/`minLength`/`maxLength`/`between`/`match`, threw a
  `FormException` (a 500). Now it is the error "Invalid value.", unless the
  field is `multiple` or `translate`; a translatable field checks those rules
  on each language's value.
- **Number without `decimals` refuses a fraction** ("Must be a whole
  number."): `3.7` was saved as `3`.
- **The cron dispatcher passes the arguments as given.** Every argument went
  through `Inflector::dasherize()` (`2026-12-03` arrived as `20261203`,
  `ABC` as `a-b-c`, option values too); now only the job and the command are
  normalised. A command with `_` (`send_emails`) is the method `sendEmails()`;
  it was turned into `send.emails`, which no job has.
- **`Service`'s daemon methods are `start()`, `stop()`, `status()` and
  `isRunning()`** (they were `__start()`, `__stop()`...: the `service` console command
  called `start()` and `stop()`, which did not exist). A subclass that overrode the
  `__` names must rename them; the loop calls `_execute()`, which a daemon
  service implements.

### Security

- **A controller name from the URL is a plain name.** With the app's
  `/:controller/:action/*`, `/Site.Pages/home` reached the Site plugin's
  `Pages` controller on any host (bypassing a host-mounted area), and a name
  with a backslash was taken as a class name. A controller or prefix with
  other characters than letters, digits and `_` is a missing controller.
- **Line breaks in email addresses and names are removed.** An address given
  to `to()`, `cc()`, `bcc()` or `replyTo()` (only `from()` was validated)
  went into the SMTP `RCPT TO` with its `\r\n`, adding commands, and a name
  with a line break added headers (e.g. a `Bcc`). `Address` now drops control
  characters from the address, mailbox, host and name (on Linux only `\n`
  was removed before, as `PHP_EOL`).

### Fixes

- `Cache::set()`'s temporary settings were never reset: the write operations
  reset `'default'` instead of their config. They now last until the next
  write, delete or clear of that config, as documented.
- The File cache's `clear()` deleted nothing with `groups` (the files are in
  the groups' folder).
- `Local::delete()` was not implemented (always false), so
  `FileStorage::delete()` did nothing and `FileStorage::move()` left the
  original; `copy()` also kept the source open, which on Windows kept a moved
  file on disk until the end of the request.
- The cron lock did not work on Windows: processes were listed with `wmic`,
  which recent Windows no longer has, and a PID was never found. They now
  come from CIM (PowerShell), `isRunning()` uses `tasklist` and `kill()`
  `taskkill`. `ProcessManager::isRunning()` was always a TypeError.
- `Configure::load('app')` looked for `.app.php`.
- `Message::to()`, `addTo()`, `cc()`, `bcc()`, `replyTo()` and their `add*`
  forms lost the name (`to('a@example.com', 'Ana')` sent only the address).
- `AddressCollection`'s `strict` option was ignored, and `count()` of a
  collection was always 0.
- `Address::email()` of a value without `@` raised a warning; it is now an
  empty address.
- Number ignored a `min` or `max` of 0.
- Date with an invalid value set the error and then threw on `new Time()`;
  Date and Datetime threw when rendering an invalid submitted value, which now
  comes back as typed, next to its error.
- An Upload with a single file given as an array (path, name...) was a
  TypeError when rendering.

- `Router::redirect('/old/*', 'https://...')` (a URL string, the documented
  form) was a TypeError that broke the whole routes file.
- A route with keys that start the same (`/p/:id/:idx`) wrote `:id` inside
  `:idx` when building URLs (`/p/5/5x`).
- A host scope with a port (`localhost:8765`, `site.local:8080/blog`) never
  matched; the port is now dropped, like `Router::host()` does.
- The Response an action returns (`return (new Response())->json(...)`) was
  not the one sent: the application sent the original, empty one.
- `Response::file()` with a Range header sent the whole file with a 206
  (resumed downloads were corrupted); `bytes=-5` was a TypeError and a range
  past the file a 206. Now the range is sent, a suffix works, an unsatisfiable
  range is a 416, and an invalid or multiple range sends the whole file.
- `Response::file()` and `compress()` raised PHP 8.2 deprecations when the
  request had no User-Agent or Accept-Encoding.

## 1.6.0 (2026-12-05)

### Breaking

- **Form login matches the username OR the email.** The `fields.username` list
  was joined by AND, so a login only worked with a value that was both. With
  none of those fields in the table no user is found (it was the first user).
- **`RateLimiter` throws a `RuntimeException` when its cache is not configured,
  cannot be used or does not store the hit.** It used to allow every hit.

### Security

- The session cookie is `SameSite=Lax` unless `session.cookie_samesite` is set
  (in php.ini or in `Session.ini`).

### Fixes

- A session `timeout` given as a string (`'2 hours'`, also `'30'`) was 0
  seconds. Numbers and numeric strings are minutes; other strings are relative
  times; an invalid one throws.
- `needsPasswordRehash()` of the authenticate objects was always false. It is
  true after a login whose stored hash uses an older algorithm or cost (the
  `Php` hasher now also compares `hashOptions`). Saving the new hash is up to
  the app: `$this->Auth->authenticationProvider()->needsPasswordRehash()`.
- `Query::count()` with GROUP BY, HAVING or DISTINCT returned the size of the
  first group; it counts the rows (the Paginator's totals were wrong).
- `Table::get()` with a cache and no `key` cached by the primary key only, so a
  `get()` with other `conditions`, `contain` or `finder` (an account scope)
  read the row cached without them. The key now includes them; with a closure
  in the options give the `key`.
- A hasMany or hasOne `contain` whose builder selected fields without the
  foreign key loaded no children. The foreign key is selected.
- `Association::deleteAll()` and `updateAll()` gave a TypeError.
- A `?` reserved by `where('x = ?')` and filled later by `addParams()` was
  sent after the parameters of the conditions added in between.
- Saving with a nested belongsTo removed the foreign key from the saved
  entity, so CounterCache did not count it.
- Saving a single record to a hasMany or belongsToMany turned off the
  association's save strategy for the rest of the request.
- `Utility\Set` did not compile on PHP 8 (`$expected{0}`): any use of it was a
  fatal error.
- `Hash::filter()` without a callback raised a PHP 8.2 deprecation (its
  default was `['self', '_filter']`).
- `src/Routing/README.md` said a plugin route falls back to the app's
  controller; since 1.3.0 it is a missing controller.

## 1.5.0 (2026-12-05)

### Features

- **The public files of plugins installed with Composer are copied at install
  time.** The new Composer script `scripts/sync-plugin-assets.php` (in the app's
  `post-install-cmd` and `post-update-cmd`, after `sync-nata-assets.php`)
  copies the `public/` folder of every installed `nataphp-plugin` with
  `"extra.nataphp.public": true` to `public/plugin/<plugin-name>/`, whether the
  app loads the plugin or not. It does not boot the app, so it needs no `.env`,
  database or cache and also runs on a build server. Until now an external
  prefix needed `plugin assets <Plugin>` by hand, or an app command that
  depended on the app's configuration.
- `ComposerPlugins::descriptors($vendorDir)` reads the plugin descriptors from
  `installed.json` without the cache; `getPlugins()` caches its result.
  `Nata\Core\PluginAssets::sync($projectRoot)` does the copy.

## 1.4.0 (2026-12-03)

### Breaking

- **`['field' => null]` is `IS NULL`, and an empty IN list matches nothing.**
  Until now both dropped the condition, so the query matched every row:
  `deleteAll(['id' => []])` deleted the whole table, `where(['parent_id' =>
  $id])` with a null id returned everything. Now `['field' => null]` is `field
  IS NULL`, `['field !=' => null]` is `field IS NOT NULL`, `['field' => []]`
  and `['field IN' => []]` are `1 = 0` and `['field NOT IN' => []]` is `1 = 1`.
  Code that passed null on purpose to mean "no filter" must leave the key out.
- **`_method` overrides only a POST, and only to PUT, PATCH or DELETE.** Any
  value was taken from any request.
- **The `Cache` middleware stores only GET and HEAD by default**, and only a 200
  that sets no cookie. An app that wants POST cached must say so in `methods`.

### Security

- **`env('REMOTE_ADDR')` no longer takes the `PC-Remote-Addr` header.** When
  `REMOTE_ADDR` was `SERVER_ADDR` (a proxy on the same machine), the header,
  which any client can send, replaced it: the client chose its own IP for
  `clientIp()` and every limit by IP, with or without `Http.trustedProxies`.
- **Components declared in `$components` get their startup.** They were loaded
  after the `Controller.initialize` and `Controller.startup` events: `Auth` and
  `Csrf` declared there never ran, and the action ran without authentication or
  token check. They now load before the events; components added to
  `$components` in `beforeFilter()` still load after them, as before.
- **The CSRF check can no longer be skipped with `_method`.** A cross-site form
  POST with `_method=GET` (or any other value) stopped being a POST and kept its
  data, and `Csrf` checked only PUT, POST, DELETE and PATCH. `Csrf` now checks
  every method but GET, HEAD and OPTIONS.
- **The `Cache` middleware no longer serves one POST's response to the next.**
  POST was cached by default with a key without the body: the second POST to a
  URL got the first one's response, its cookies (the CSRF token) included,
  without the action running. The default key now includes the request data.
- **`Html::attrs()` escapes attribute values.** It only switched the delimiter
  to `'` when a value had a `"`, so a value with both quotes left the
  attribute. Every helper and form element builds its attributes with it:
  a hidden field showed its posted value raw (reflected XSS), and an uploaded
  file's name went into `data-files` (stored XSS). Values are now escaped with
  `htmlspecialchars(…, ENT_QUOTES)`, without escaping existing entities again.
- **An upload accepts a path outside `uploads/tmp/` only for a file the record
  already has.** An `id` in the posted file was enough, so a user could attach
  any file of the store (another user's) to the record, or any file of the
  server with an absolute path. Absolute paths are refused.
- **The `Local` file storage adapter keeps keys inside its root.** A key with
  `..` wrote and read outside the store, and `read()`, `info()`, `exists()` and
  `get()` took any full path of the server (on Windows, any key with `:/`).
  A full path is accepted only inside the root, as `put()` returns it.
- **The JsonWebToken service refuses to sign without a secret.** With no
  `secret` (the default), tokens were signed with an empty key and anyone
  could forge one. A secret of at least 32 bytes is now required. `valid()`
  also checks the expiration (a token expired a year ago was valid; a token
  without `exp` is valid only with no `expirationTime`), compares the
  signature with `hash_equals()`, uses the configured algorithm instead of the
  one the token names, and checks the audience, which was never written when
  an issuer was configured. `refresh()` works (it called a method that does
  not exist) and the service has `decodePayload()`, which the component
  called.

### Fixes

- **`save()` closes the transaction it opens on any exception.** Only a
  retryable exception was caught: a unique index violation, a foreign key or an
  SQL error left the transaction open, and every later save of the request
  became a savepoint that was never committed. It is now rolled back and the
  exception rethrown. A retryable exception (deadlock, lock wait) is retried
  once after a rollback, and only when the save owns the transaction.
- **Groups without a key inside an OR are AND-ed.** `['OR' => [['a' => 1, 'b'
  => 2], ['c' => 3]]]` was `a OR b OR c`, wider than `(a AND b) OR c`. A string
  without a key (`['a' => 1, 'b > 2']`) gave a TypeError and is now a
  condition.
- **DATE columns are saved as given.** A date was converted to UTC like a
  datetime: `'2026-07-10'` in Lisbon (UTC+1 in summer) was saved as
  `'2026-07-09'`. A date is now written as the calendar date of the value, in
  its own timezone.
- **`Table::insert()`, `update()` and `delete()` pass their options to the model
  events.** `CounterCache::afterDelete()` needs them: deleting through
  `Table::delete()` threw an ArgumentCountError after the row was deleted, and
  the counter was not updated.
- **`ConnectionManager::create()` never returns a connection to another
  database.** It named a runtime configuration `rand(10, 100)`: two
  configurations with the same number shared the connection opened first.
  The name now comes from the settings. `ConnectionManager::config()` drops the
  open connection of a name whose settings change.
- **The Redis cache engine has a prefix of its own and falls back when the
  server is down.** Its default prefix was null, so `Cache::clear()` deleted
  every key of the Redis database (other apps', sessions); it now uses the
  automatic prefix of the other engines (existing entries are missed once) and
  clears with SCAN only its own keys. A connection error was caught as a class
  that does not exist, so a server down threw instead of falling back to the
  next engine. A missing key reads as null, so `Cache::remember()` computes it
  (it returned false). `delete()` uses `del()`, as phpredis 6 removed
  `delete()` and `getKeys()`.

## 1.3.0 (2026-12-03)

### Features

- **External prefixes: an area from a Composer package, mounted by the app.**
  A `nataphp-plugin` package with `"routes": false`, mounted with
  `Router::scope('host', ['plugin' => 'Site'], ...)`, serves its controllers
  and templates on that host only; the app overrides templates in
  `templates/plugin/Site/`. This already worked and is now covered by
  `tests/Core/ExternalPrefixTest.php` and documented in
  `src/Routing/README.md` («External prefixes»).
- **`Plugins.composer` chooses which discovered plugins load.** `except`
  (never load) or `only` (load only these), with package or plugin names. Until
  now every installed `nataphp-plugin` loaded, and one with `"routes": true`
  registered its routes on every host of the app.
- **`Plugin::load()` takes `package`.** `Plugin::load('Site', ['package' =>
  'acme/site', 'routes' => false])` reads the path from
  `vendor/composer/installed.json`, so the app can load a Composer plugin with
  its own options without writing the path.

### Fixes

- **A plugin route no longer reaches the app's controller.** When the plugin
  had no controller of the routed name, the dispatcher took the app's
  controller of that name: `/admin/geography/users` (core plugin routes) ran
  `App\Controller\Users` without the `admin` prefix, and a plugin mounted on a
  host served app controllers there. A plugin route now finds only the
  plugin's controller (or the core's) and is a missing controller otherwise.
  Routes without a plugin keep the fallback from a prefix to the app's
  controller.
- **Plugins load their `config/bootstrap.inc.php` and `config/routes.inc.php`
  on their own on Linux.** Without the `bootstrap`/`routes` options,
  `Plugin::load()` looked for `Config/…` but included `config/…`: on a
  case-sensitive filesystem neither file was loaded.
- **Routing reads the host the request asked for.** `Router::parse()` read
  `SERVER_HOST`, which no server sets: the scope filter never matched a host
  scope (host and path scopes were not tried first on their host, like path
  scopes) and the routing cache (`Router::cache()`) kept one answer per URL for
  every host. The `[host]` route condition read `SERVER_NAME`, which behind
  nginx is the server block's first `server_name`, not the host asked for. Both
  now use the new `Router::host()`: `HTTP_HOST` without the port (as
  `Request::host()`), or `SERVER_NAME` without a Host header. On Apache
  (`UseCanonicalName Off`) the host is the same as before.
- **`Cache::read()` lost forgotten debug code** that always returned `null`
  for the key `mailbox_customlabels_4`.

## 1.2.1 (2026-12-02)

### Fixes

- **The view cache works with Smarty 5.** `View::cache()` never reached the
  Nata cache: the Smarty cache resource was written for the Smarty 3/4 API, so
  loading it was a fatal error, `Nata\View\Smarty` set the Smarty 3
  `caching_type` (a dynamic property: Smarty kept its own file cache) and
  `Nata\View\View` called the deprecated `registerCacheResource()`. The
  resource now extends Smarty's `KeyValueStore` and keeps the rendered views in
  the view's Nata cache configuration; both views call `setCacheResource()`.
  - Clearing the whole view cache invalidates it instead of calling
    `Cache::clearAll()`, which emptied every cache configuration of the app.
  - `clearCache($template, $cacheId)` deletes the cached template: Smarty 5's
    `KeyValueStore::clear()` built a key that never matched the one written.
  - Views cached with `View::cache()` used Smarty's file cache until now and
    move to the Nata cache configuration given to `cache()`.
- **`merge_compiled_includes` is set with the Smarty 5 API.** The views wrote
  `inheritance_merge_compiled_includes`, a Smarty 3 property: a dynamic
  property (deprecated in PHP 8.2) that never reached Smarty. They now call
  `setMergeCompiledIncludes()`: false by default, true with the view cache.

## 1.2.0 (2026-12-02)

### Security

- **`Request::clientIp()` no longer trusts headers the client can send.** It
  returned `Client-IP` or `ClientAddress` when present (and, with
  `$safe = false`, `X-Forwarded-For`) from any request, so a client could pick
  its own IP and pass any limit per IP (login attempts, the maintenance mode
  `allowedIp`). It now returns `REMOTE_ADDR`. Behind a proxy or CDN, set
  `Http.trustedProxies` (CIDR ranges or addresses) and, if it is not
  `X-Forwarded-For`, `Http.clientIpHeader` (Cloudflare: `CF-Connecting-IP`).
  The header is read only when `REMOTE_ADDR` is a trusted proxy, from right to
  left, skipping trusted proxies; an invalid value falls back to `REMOTE_ADDR`.
- **Core code no longer drops conditions set earlier on a query.** Several
  places called `where()`, which replaced the existing conditions, on a query
  that could already have some:
  - `Table::get($id, ['conditions' => ...])` and `get($id, ['finder' => ...])`
    ignored the conditions and the finder's filters, so
    `get($id, ['conditions' => ['account_id' => $account]])` returned the row
    of any account;
  - a `contain()` callback on a `belongsTo` or `hasOne` association lost its
    conditions;
  - `find()->where()` in Auth, the Database session handler, Translate and
    VersionedHistory lost the filters of an app's own `findAll()`.

  They now use `andWhere()`. The `conditions` and `having` options of
  `find()` / `applyOptions()` also add to the existing conditions instead of
  replacing them.

### Upgrading

- **`where()` and `having()` add to the existing conditions instead of
  replacing them**, like `andWhere()` / `andHaving()` (and like Laravel and
  CakePHP). Each call narrows the query; `where([])` / `having([])` add nothing
  and no longer clear. Code that called them to reset a query must call
  `clearWhere()` / `clearHaving()` first: `clearWhere()->where([...])`.
- `applyOptions(['conditions' => ...])` (and `'having'`) on a query that
  already has conditions now adds to them. Code that used it to replace them
  should call `clearWhere()` first.
- `$safe` is ignored. Apps behind a proxy that relied on `clientIp(false)` or on
  `Client-IP` get the proxy's address until they configure
  `Http.trustedProxies`.

### Added

- **`Query::clearWhere()` and `Query::clearHaving()`** remove every WHERE or
  HAVING condition and its parameters: the explicit way to start a query over,
  now that `where()` adds. The docblocks of `where()`, `orWhere()`, `having()`
  and `orHaving()` spell out how each one combines with the existing
  conditions, including that `orWhere()` gives `(existing) OR (new)` and so
  bypasses existing filters.
- `Nata\Utility\IpAddress`: `isValid()`, `inRange()` (CIDR, IPv4 and IPv6) and
  `inAnyRange()`.
- **`Table::$_matchUnique` / `matchUnique()` and the `matchUnique` option of
  `save()`** choose which unique indexes may identify the existing row of a new
  entity without a primary key: `false` (insert), `true` (any unique index), or
  the columns of one or more indexes (`['email']`, `[['account_id', 'slug']]`).
  The option overrides the table's value and applies to that table only, not
  to associated tables.

### Fixes

- `where()` and `having()` without arguments on an ORM query return the current
  WHERE / HAVING part, as documented. The ORM override always passed `null` to
  the parent, which threw a `TypeError`.
- **`orHaving()` joins the entries of an array with AND, like `orWhere()`.**
  `orHaving(['a >' => 1, 'b <' => 2])` gave `(existing) OR (a > 1 OR b < 2)`;
  it now gives `(existing) OR (a > 1 AND b < 2)`. For an OR between the
  entries, use `['OR' => [...]]`.
- **`save()` no longer updates another row through a unique index.** It looked
  for `pk = ? OR unique index 1 OR unique index 2 ... LIMIT 1` on every save:
  a loaded entity whose email changed to another user's email updated that
  other user (with the first user's dirty fields) and reported success. An
  entity with its whole primary key is now matched by it alone, and the
  duplicate fails as it should. Unique indexes are tried only for entities
  without a primary key, and if they match different rows `save()` throws a
  `LogicException` instead of picking one at random.
- A unique column holding `0` or `"0"` now takes part in the match (it was
  treated as empty and the insert failed on the duplicate).
- `Model.afterInsert`/`Model.afterUpdate` follow the operation done:
  `afterUpdate` when a new entity matched an existing row (it fired
  `afterInsert`). `beforeInsert`/`beforeUpdate` still follow what the entity
  claimed before the match, since the match needs the associations saved
  first. After `save()`, `wasNew()` is `true` only if a row was inserted.

### Deprecated

- **Matching by unique index without declaring it.** `$_matchUnique` defaults
  to `null`, which still matches by any unique index but logs a warning (once
  per table and index every 24 hours, with the caller, through a marker file
  in `TMP`) whenever a row is found that way.
  The default will become `false`. Declare `protected $_matchUnique = true;`
  (or the columns) on the tables that rely on it. BelongsToMany junction tables
  and Translate i18n tables are set to `true` by the core.

## 1.1.9 (2026-12-01)

### Fixes

- **A nested `OR`/`AND` is always wrapped in parentheses when it joins more
  than one condition.** `QueryExpression::_wrapSqlExpression()` wrapped it only
  when it had more than one parameter, so
  `['municipality_id' => 7, 'OR' => ['valid_to IS' => null, 'valid_to >=' => $date]]`
  (one parameter) gave `municipality_id = ? AND valid_to IS NULL OR valid_to >= ?`
  and matched rows of every municipality. A nested condition with a single
  condition is still written without parentheses.
- **`Auth::setUser()` renews the session id** before writing the user, as its
  docblock promised (session fixation: an id fixed before the login stayed
  valid and authenticated afterwards).
- **A subquery's parameters are read after its SQL is built** in `Comparison`
  (`IN`/`=` subqueries) and in `Query::_selectExpression()`, as `Query::from()`
  already did. Parameters an ORM query adds while building its SQL (e.g. a
  `Model.beforeFind` condition) were lost: an invalid parameter number in MySQL,
  a `NULL` parameter and wrong results without warning in SQLite.
- **`Session` works in memory on the command line.** `start()` called `id()`
  before marking the session as started, and `id()` calls `start()`: infinite
  recursion on any read or write in tests and commands.
- **`Table::get()` with `cache` and no `key`** builds the key with the
  connection's `getConfigName()`. It read a nonexistent `Connection::$config`:
  a warning, and a key shared by every connection with that table.
- **`Response::file()` no longer closes the caller's output buffer.** The
  buffer is cleared in `send()`, when the file is really sent.
- **`View` and `Controller` allow dynamic properties** (`#[\AllowDynamicProperties]`),
  so `loadHelper()`/`loadComponent()` emit no PHP 8.2 deprecation.

## 1.1.8 (2026-11-26)

### Fixes

- **Views of a plugin controller no longer crash.** `Smarty::_paths()` camelized
  the plugin set on the view with `Inflector::camelize()` without importing it
  (`Nata\View\Inflector` not found), so any template named without the
  `Plugin.` prefix in a plugin controller failed with a fatal error.

### Added

- **The app overrides a plugin's templates.** For a plugin template the view
  now searches `templates/plugin/{Plugin}/{channel}/{prefix}/{folder}/` (up to
  `templates/plugin/{Plugin}/`) before the plugin's own folders. Before, the
  plugin always won: the app's file with the same path was only used when the
  plugin had none, which still works as a fallback (the app's other folders
  keep their place after the plugin's). This covers layouts and `{include}`s too.
  Example: `templates/plugin/PlatformAdmin/http/Platform/Dashboard/index.tpl`
  replaces the plugin's `Platform/Dashboard/index.tpl`.

## 1.1.7 (2026-11-25)

### Fixes

- **Column names are always quoted.** Conditions (`where`, `andWhere`,
  `orWhere`, `having`, join conditions, closures and the `QueryExpression`
  helpers such as `eq()` or `isNull()`) never quoted the column, and `ORDER BY`,
  `FIELD()`, `SET` and the INSERT columns quoted it only when Doctrine's
  reserved word list knew it. MariaDB reserves `PORTION` (since 10.4) and no
  Doctrine list does, so any query naming a column `portion` worked on MySQL and
  failed on MariaDB with a syntax error -- including the lookup `save()` runs on
  unique indexes. A plain `column` or `Alias.column` is now quoted part by part
  with the connection's platform (`Query::quoteColumn()`), or with backticks for
  an expression built without a query; expressions, function calls and names
  already quoted are left as they are. Table names and aliases are unchanged.

## 1.1.6 (2026-11-24)

### Fixes

- **Form lengths count characters, not bytes.** `Input::getValueOutput()` cut
  the value at `maxLength`/`length` with `substr()`: a cut inside an accented
  letter is invalid UTF-8, which `htmlspecialchars()` turns into `''`, so a
  field with accents could come back to the form empty (on an edit form, or
  after a validation error). It now uses `mb_substr()`. `length` validated with
  `strlen()` (now `mb_strlen()`), and the `length`, `minLength`, `maxLength`
  and `between` messages reported the byte count. `maxLength` can be used
  again instead of `'attrs' => ['maxlength' => …]` plus a check in the table.

### Added

- **`Form::allowFiles()`** (and the `allowFiles` config option). `isValid()`
  still refuses requests carrying `$_FILES` by default; with `allowFiles` on,
  a plain multipart form whose controller reads its own file inputs validates
  normally, without emptying `$_FILES` first. It also sets
  `enctype="multipart/form-data"`. AJAX forms are sent as JSON and cannot
  carry files: use it with `ajax(false)`.
- **`Nata\Cache\RateLimiter`**: sliding-window limiter over a cache
  configuration (`hit()`, `remaining()`, `reset()`), as copied until now
  between apps (appontece, acertev, sergiodinislopes.pt).
- **`Nata\Form\Honeypot`**: bot trap for public forms without session or
  cookie: a hidden field bots fill, plus a time token signed with
  `Security.salt` that refuses posts sent faster than `minSeconds`
  (`html()`, `fields()`, `isBot()`, `reason()`).

## 1.1.5 (2026-11-20)

### Security

- **Database passwords no longer show when printed.** A deprecation notice in
  `Nata\Database\Connection` (`str_replace()` on a null `App.encoding`), with
  Xdebug collecting parameters, printed the whole connection configuration,
  password included, in the stack trace. Now:
  - the password is held by `Nata\Database\Password`, which prints as an empty
    object in `var_dump()`, `print_r()`, `var_export()`, `json_encode()` and
    Xdebug, and refuses `serialize()`; only `reveal()` gives the value;
  - it reaches the Doctrine driver only at connect time, through a DBAL
    middleware (`Nata\Database\Driver\PasswordMiddleware`), so the Doctrine
    connection never holds it;
  - the configuration parameters of `Connection::__construct()`,
    `ConnectionManager::config()` and `ConnectionManager::create()` are
    `#[\SensitiveParameter]`: PHP and Xdebug show `[Sensitive Parameter]` in
    stack traces;
  - the deprecation notice itself is fixed.

  Rotate any database password that may have been printed by an earlier
  version (logs, error pages, terminal output).

### Behaviour changes

- **`getDoctrineConnection()->getParams()` no longer contains `password`.**
  Code that read the password from there (for example to run `mysqldump` or
  the `mysql` client) must read it from the connection configuration instead:

  ```php
  $settings = ConnectionManager::config($name);
  $password = $settings['password'] instanceof Password ? $settings['password']->reveal() : (string)($settings['password'] ?? '');
  ```

  `ConnectionManager::config()` still returns the password as it was given.
- **`ORM\Behavior\ChangesHistory` was removed** (unused; `VersionedHistory`
  remains). Applications that still attach it must drop it before updating.
