# NataPHP: notes for agents

What an agent needs to know to use NataPHP (`nataphp/core`, namespace `Nata\`)
well: what the framework already does, how it behaves where it is not
obvious, and where the details are. It ships with the package, so it matches
the installed version. An application loads it from its own `CLAUDE.md`:

```
@vendor/nataphp/core/CLAUDE.md
```

The last section is for work on the core itself.

## Before writing code, check what the core does

NataPHP started as a derivative of CakePHP and has grown its own way. Knowing
CakePHP helps, but do not assume it: check the source (`vendor/nataphp/core/src`),
the guides below and `CHANGELOG.md` (its **Breaking** sections) for the
installed version (`composer.lock`). Before writing a helper, a component or
a workaround, look for it in the core; when the core lacks it or has a bug,
propose a change to the core instead of a workaround in the app.

| Area | What there is | Read |
|---|---|---|
| ORM queries | `where()` semantics, finders, `contain()`, `matching()`/`notMatching()`/`orMatching()` with OR/AND groups, `innerJoinWith()`/`leftJoinWith()`, polymorphic associations, primary keys | [docs/orm/queries.md](docs/orm/queries.md) |
| Translations | choosing the language (`Locale` middleware, `withLocale()`), language codes, catalogues (app over plugin over core), plurals, contexts, `i18n_extract`, compiled catalogues, JavaScript dictionaries, `Format` and the `number`/`currency`/`percent` modifiers, Translate | [docs/i18n.md](docs/i18n.md) |
| Copying records | `Entity::duplicate()`, with associations | [docs/orm/duplicate.md](docs/orm/duplicate.md) |
| Behaviors | Tree (`find('tree'/'path'/'children'/'treeList')`), Translate, VersionedHistory (`restoreVersion()`, `getVersionHistory()`), CounterCache, Enum (`enum('field')` → `EnumSet`), Proximity (`find('nearest'/'withinBounds')`), Search | `src/ORM/Behavior/` |
| Forms | form classes, elements, `{Form->…}` helper, themes (`daisyui`), groups of rows, `showWhen`, AJAX, uploads, `botProtection()` | [docs/form/README.md](docs/form/README.md), [src/Form/README.md](src/Form/README.md) |
| Routing | routes, prefixes, plugins on a host (`Router::scope('host', …)`), signed query strings (`Request::signedQuery()`) | [src/Routing/README.md](src/Routing/README.md) |
| Collections | `Nata\Collection\Collection` | [src/Collection/README.md](src/Collection/README.md) |
| Middleware | `CsrfProtection`, `CheckMaintenanceMode`, `Cache`, `Cors`, `Locale`, `Routing` | `src/Http/Middleware/` |
| Files | stores `Local`, `CloudflareR2`, `AwsS3`, `DigitalOceanSpaces`, `Hetzner`; thumbnails; presigned uploads | `src/FilesystemManager/` |
| Email | transports `Smtp`, `PhpMailer`, `Resend`, `Sendgrid`, `Sendmail`; an IMAP client (needs `ext-imap`) | `src/Email/` |
| Console | `bin/nata.php <command>`, `plugin` (assets, install, schema…), `service` daemons, `i18n_extract`, `generate_i18n_js`, `bin/cron.php` | `src/Command/`, `src/Console/` |
| Utilities | `Validation` (`fiscalId()` for the PT NIF…), `Security::encrypt()`, `IpAddress`, `Hash`, `Inflector`, `Nata\Cache\RateLimiter`, `Nata\Form\Honeypot` | `src/Utility/`, `src/Cache/`, `src/Form/` |

**Not in the core** (each application has its own, if any): schema migrations
(`schema_migrate`), a `Log` mail transport, an `{Asset->url}` helper with
`?v=`, test base classes (`DatabaseTestCase`, fixtures, HTTP test servers),
`stagedUpload()`, `PushChannels`, HX-* response headers.

## ORM

- `where()` **adds** conditions, finder scopes included; `clearWhere()`
  starts over. `orWhere()` is `(everything so far) OR (new)` and escapes tenant
  and permission scopes: group alternatives in `['OR' => […]]` instead.
- `['field' => null]` is `IS NULL`; an empty `IN` list matches nothing. Never
  pass null to mean "no filter": leave the condition out.
  `['field IS' => $value]` is `IS NULL` or `=`, whichever the value needs.
- Operators (any case): `= != <> < <= > >= LIKE NOT LIKE IN NOT IN BETWEEN
  NOT BETWEEN IS IS NOT`; anything else after the field throws (since 3.11).
  Groups: `OR`, `AND`, `NOT`; a closure gets a `QueryExpression`.
- In `select()`, a string under a key is a **column** (`['author' => 'Authors.name']`);
  anything else there throws. Write expressions with `$query->func()`
  (`['total' => $func->sum('Orders.total')]`, arguments are columns, text
  values go through `$func->value()`), never by putting values into SQL
  strings. See [docs/orm/queries.md](docs/orm/queries.md).
- To filter by an association use `matching()`: it is an `IN (subquery)`, so
  rows never repeat and `count()` is right. To sort or select by a belongsTo
  or hasOne, use `innerJoinWith()`/`leftJoinWith()`, which also load it.
  `contain()` only loads (one batched query per association) and cannot sort
  the main rows. An association's `conditions` apply in all three (in
  `matching()` and joins since 3.11). See [docs/orm/queries.md](docs/orm/queries.md).
- The junction row of a belongsToMany is in `_joinData` only with the
  association option `through`.
- A contained hasMany is a `ResultSet` (iterable, `Countable`), never an
  array: iterate it or call `->toArray()`; do not cast it with `(array)`.
- The primary key is the one the Table declares in `$_primaryKey`, or `id`;
  it is never read from the database. Declare it when it is not `id`.
- `save()`:
  - skips an entity with nothing dirty; trims strings; silently skips an
    empty value for a NOT NULL column; stores datetimes in UTC and fills
    `created`/`updated`;
  - saves every dirty loaded association (`'associated' => true` is the
    default): never set an in-memory object you do not want written (the
    signed-in user, a copy) as an association of an entity you save; store
    its id;
  - an entity with a primary key is matched by that key only. For a new
    entity without one, `$_matchUnique` decides: `false` inserts, `true` or a
    list of index columns updates the row found by a unique index. Its default
    `null` still matches any unique index and logs a deprecation; declare it
    on every table (typically `false` in the app's base table, `true` on a
    Translate `*_i18n` table);
  - a `beforeSave` that returns `false` cancels the save (since 2.0.0), a
    `beforeDelete` that returns `false` the delete (since 3.11);
  - give a JSON column an array: a string is encoded a second time.
- A unique index gives no friendly error (a DBAL exception): check before
  saving, and lock the parent row (`SELECT … FOR UPDATE`) when requests race.
- `updateAll()`/`deleteAll()` run no entity hooks or behaviors (no
  VersionedHistory, no `beforeSave`) and no finder scopes.
- There is no `patchEntity()`: `set()` the fields, or `fill($data)` with the
  entity's `$_fillable` for untrusted input. In `afterSave()` the entity is
  clean: use `cleaned('field')` or `hasChanged('field')`, or compare in
  `beforeSave()`. `hasChanged()` is a value replaced by another: on an
  insert it is false; `cleaned()` and `wasNew()` tell what was inserted.
- `Enum`: an entity refuses a value not in the list (an error, and the save
  fails); `allowEmpty` lets `''` through; `$entity->field_text` is the text.
- Saving a hasMany with `dependent` and the default `compare` strategy
  deletes the associated rows that were not submitted; without `dependent`
  their foreign key is set to NULL. A submitted child `id` is adopted, i.e.
  moved onto this parent: restrict submitted ids to rows the parent owns.
- The ORM never cascades deletes: delete dependent rows (e.g. files of a
  polymorphic association) in `afterDelete()`.
- Polymorphic associations into a shared table (`files`): always set
  `foreignAssociationName` when one table has more than one association into
  it.
- Translate: when `_locale` is not set it takes `I18n::locale()` ('en' in the
  CLI): set it in `beforeSave()`. A null translation is not saved: delete the
  `_i18n` row yourself. Reads follow the `I18n::locale()` of each query
  (since 3.11), falling back to its language, `defaultLocale`, the source
  locale. Filter or sort by the translation with
  `$table->translated('field', $query)` (since 3.13); `where(['name' => …])`
  is the table's own column.
- Transactions: `$table->connection()->transactional(fn() => …)`; inner ones
  nest as savepoints.

## Controllers and HTTP

- There is no `Controller::initialize()` (it throws since 2.0.0): per-request
  setup goes in `beforeFilter()`.
- `redirect($url, $status = 302, $exit = true)` ends the request with `exit`;
  pass `$exit = false` to go on. On an AJAX request it answers 201 with the
  target in the `Nata-Location` header, which `nata.js` follows.
- `$this->request->allowMethod(['post'])` answers 405 for other methods.
- A request with `HX-Request: true` (htmx, boosted links included) is
  rendered without the layout. Force it with `$this->render(null, 'layout')`.
- `$this->viewBuilder()->template('_rows')` renders a partial.
- The error renderer calls a method named after the exception before
  `error400`/`error500`, e.g. `houseGone()` for `HouseGoneException`.
- `beforeShutdown()` runs after rendering (e.g. for an ETag).
- `$request->clientIp()` is `REMOTE_ADDR` unless that address is in
  `Http.trustedProxies`; then it reads `Http.clientIpHeader` (behind
  Cloudflare: `CF-Connecting-IP`).
- The core sends no security headers (CSP, HSTS, X-Frame-Options): the
  application does.
- `Auth`: session key `Auth.User` (do not store your own data under `Auth.*`);
  `$this->Auth->allow()` for public actions. `redirectUrl()` does not
  validate the URL it stores: check it is an internal path.

## CSRF and public forms

- CSRF is the `Nata\Http\Middleware\CsrfProtection` middleware (since 2.0.0),
  added after `Routing` in `Application::middleware()`. It checks every
  request but GET/HEAD/OPTIONS before the controller: cookie `csrfToken`,
  field `_csrfToken`, header `X-CSRF-Token`. Its only exemption hook is the
  `skip` option, a `callable(Request): bool` (webhooks, one-click
  unsubscribe).
- Every POST form drawn with `{Form->open}` carries `_csrfToken` (since 3.0).
  The application's own `fetch()` and htmx calls must send the header:
  `nata.min.js` adds it to `fetch()`; htmx needs it in `htmx:configRequest`.
- A request over `post_max_size` arrives as an empty POST, without the token,
  and gets a 403.
- Public forms: `$form->botProtection()` (trap field, signed time, one
  submission per form shown, proof of work, rate limit; since 3.5.0), or
  `Nata\Form\Honeypot` with `Nata\Cache\RateLimiter` (cache config
  `rate_limit`).

## Forms

Read [docs/form/README.md](docs/form/README.md) before building a form. The
points that most often go wrong:

- A form class says what is asked, never how it looks: a `theme` or
  `labelAsPlaceholder` option throws (since 3.0). Templates draw fields with
  `{Form->field name=…}`, `{Form->group name=…}`, `{Form->control}`,
  `{Form->button}`.
- To change a theme template, put a file with the same name in the app's
  `templates/Form/<theme>/` (`field.tpl`, `row.tpl`, `group.tpl`,
  `widget/<name>.tpl`). Never edit `vendor/`.
- Forms are AJAX by default (`$_ajax = true`, JSON body); a form that posts
  files needs `allowFiles()` and `ajax(false)`. A request with files is
  refused without `allowFiles()`.
- Field names are namespaced (`form_name__sub[field]`); read values with
  `$form->elements()->get('field')->value()`. An element's `value` option is
  its default. A form with no fields is never "submitted": give it a hidden
  field.
- Errors: `$form->invalidate('field', $message)` (group rows:
  `invalidate('rows.3.name', …)`), form-wide `$form->error($message)`.
- `select`, `radio` and `checkbox` accept only their options
  (`'onlyOptions' => false` for options filled in the browser). In an options
  list, `label => value` is the default; `OptionRegistry::valueAsKey(true)`
  for `[id => label]`.
- HTML attributes go under `'attrs'`; other top-level keys are ignored.
- `number` is masked text by default (`'mask' => false` for the numeric
  keypad); for typed amounts use `number` with `'decimals' => 2`: `decimal`
  rejects `7` and `27,40`.

## Views (Smarty 5)

- Smarty does **not** escape output: every `{$value}` with user data needs
  `|escape`.
- `{assign}` takes only literals or variables; concatenate with `|cat:`.
  Wrap JavaScript with `{` next to a character (`{2,}`, `{a:1}`) in
  `{literal}`.
- Templates read configuration through `$nata.configure` (e.g.
  `{$nata.configure.Brand.primary}`).
- `{Url->get url='/x'}` gives the routed URL, with no version suffix.
- Translation modifiers: `__`, `__n` (`{'%s order'|__n:'%s orders':$n:$n}`),
  `__d`, `__x`, `__dn`, `__dx`, `{t}`; `intl_format` for dates.
- In debug, PHP warnings are printed into the page as
  `<pre class="cake-error">` with a 200: tests should fail on that marker.

## I18n and time

- Use `Nata\I18n\Time`, not `DateTime`: `new Time($value, 'Europe/Lisbon')`,
  immutable with `['immutable' => true]`.
- A fixed clock for tests: `Configure::write('Time.now', …)`. Only
  `new Time('now', $tz)` and the modifier keywords (`'start of day'`,
  `'end of month'`, `'this week'`…) read it; `'today'` and `'tomorrow'` use the
  real date.
- Read [docs/i18n.md](docs/i18n.md) before adding a language or translated
  text. Source strings are English sentences in the code, never keys; never
  concatenate translated pieces; `__n()` for every count; `__x()` when a word
  has two meanings.
- `__()` uses `vsprintf` unless the message contains `{0` (ICU): write `%s` or
  `{0}`, never `:name`. Arguments go one by one (`__('%s and %s', $a, $b)`,
  since 3.12.1; in JavaScript since 3.13) or as a list.
- The language of a request: the `Locale` middleware (after `Routing`, before
  `Cache`) chooses among `I18n.locales` from the route's `language`, the query
  (`query` option), the `locale` cookie, `Accept-Language`, then the default
  (since 3.13). A one-language app sets `I18n::locale()` in the bootstrap.
  Without either, it is the `Accept-Language` language, or the default locale
  (the CLI). Another language for a while (an email to a user):
  `I18n::withLocale($code, fn() => …)`, which sets the locale back.
- Language codes are case- and separator-insensitive, and an unknown region
  is its language (`pt-PT`, `pt_PT` → `pt`; `pt_BR` → `pt-br`, since 3.12).
  For ICU `pt` is Portugal (`I18n::intlLocale()`, since 3.13): Brazilian
  formats only come from `pt-br`.
- Catalogues: `<root>/<lang>/<domain>.po` (`por/`, `pt_br/`…). Every file
  found adds what the ones before it lack (since 3.13): the app over a plugin
  over the core's own catalogue (Portuguese), a region over its language.
  Change a core message by translating it in the app's `.po`.
  `php bin/nata.php i18n_extract --update` adds the messages of the code
  that a `.po` lacks.
- Plurals follow each catalogue's `Plural-Forms` header (since 3.12; without
  it `n != 1`): write it in every `.po`. Fuzzy and empty `msgstr` are not
  translations.
- Catalogues are compiled to `TMP/cache/i18n/*.php` and the JavaScript
  dictionaries written to `public/i18n/` (if the folder exists) when a `.po`
  changes (since 3.13): nothing to run on deploy.
- Numbers and money: `Format::number()`/`currency()`/`percent()` and the
  modifiers `|number`, `|currency`, `|percent` (since 3.13), never
  `number_format()`. ICU separates thousands with a no-break space
  (U+00A0): `"1\u{a0}234,50\u{a0}€"` in tests.

## Console, cron, configuration

- Commands: `php bin/nata.php <name>`, classes in `src/Command/`. Scheduled
  work: a console command from cron (with `flock`), or `bin/cron.php`.
- `.env` sets `APP_DEBUG`, `APP_DEVELOPMENT`, `DB_CONFIG`, `DB_TEST_NAME` and
  `SECURITY_SALT` (a weak salt is refused with debug off); `config/local.inc.php`
  is optional and wins. Fixed settings go in `config/bootstrap.inc.php`.
- Frontend assets: `public/nata/` must equal the installed core's
  `frontend/dist` (`scripts/sync-nata-assets.php`, run by Composer on
  install and update).
- Plugins are Composer packages of type `nataphp-plugin` in `vendor/nataphp/`;
  `Plugins.composer` `only`/`except` choose which load. Never edit a plugin
  inside an application: change its own repository and release it.

## Working on the core

- Work in a worktree (`.claude/worktrees/<name>`) with its own
  `composer install`. Never link `vendor/` or a source checkout with a
  junction or symlink.
- Tests: `php vendor/bin/phpunit` (SQLite in memory for the ORM; see
  `tests/ORM/MatchingTest.php` for the setup). A bug fix comes with a test
  that fails without it. Known, unfixed bugs are listed in `nataphp-bugs.md`
  in the main checkout (not versioned).
- A change to the public API or to behaviour goes, in the same commit, into:
  `CHANGELOG.md` (with a **Breaking** section when an application can break),
  the guide in `docs/` that covers it, and this file when it changes a rule
  above. A release bumps `src/basics.inc.php` (`VERSION`), `package.json` and
  `package-lock.json`, and is tagged `vX.Y.Z`.
- Style: no column alignment, `use` statements instead of inline `\Class`,
  a docblock with `@param`/`@return`/`@throws` on every method, braces always,
  code and messages in English.
