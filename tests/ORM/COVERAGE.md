# ORM test coverage

What the tests in `tests/ORM/` cover, and what is still not covered. A bug
fix or a new ORM feature comes with a test here; update this list with it.

New test classes extend `OrmTestCase`: one SQLite database in memory per
test, the tables of `schema()`, and the JSON type registered as on MySQL.

## Covered

| Area | Tests |
|---|---|
| Conditions: operators (any case), `IN`/`NOT IN` and empty lists, `NULL`, `IS`/`IS NOT` with a value, `LIKE`, `BETWEEN`, `OR`/`AND`/`NOT` groups, raw strings, closures, `where()` adds, `clearWhere()`, `orWhere()`, bound values, unknown operators | `QueryConditionsTest` |
| Query building: `order`, `limit`/`offset`/`page`, `select`, `distinct`, `count()` (limit, group, later conditions), `first()`/`firstOrFail()`, `isEmpty()`, `toArray()`, `hydrate(false)`, custom and dynamic finders, `find('list')` (key, value, group), `find('threaded')`, `formatResults()`, `get()`, `exists()`, results kept after the first run | `QueryBuildingTest` |
| `having()`, `clearWhere()`/`clearHaving()`, `where()` replacing before 1.2 | `QueryHavingTest`, `QueryClearTest`, `QueryWhereReplaceTest` |
| Save: insert, update of the dirty fields only, nothing dirty, trim, empty values for NOT NULL and nullable columns, booleans, datetimes in UTC, the fixed clock, event order, `beforeSave` changing or cancelling, `hasChanged()`/`cleaned()` in `afterSave`, `fill()` with `$_fillable`, transactions and savepoints | `TableSaveTest` |
| Delete: `beforeDelete` cancelling, a row already gone, `updateAll()`/`deleteAll()` without events, `deleteAll([])` | `TableSaveTest` |
| Transactions closed on errors, DATE columns, event options | `SaveTransactionTest` |
| `$_matchUnique` | `SaveMatchUniqueTest` |
| Associations: `contain()` of belongsTo, hasOne, hasMany (`ResultSet`), belongsToMany (`_joinData` with `through`), builders, nested, association `conditions` in `contain()`, `matching()` and joins; saving each kind; hasMany `compare` (dependent or not), `append`, `replace`; `associated => false`; no cascading delete | `AssociationsTest`, `AssociationFixesTest` |
| `matching()`, `notMatching()`, `orMatching()`, OR/AND groups, NULL foreign keys, entity argument, custom primary keys, polymorphic hasOne | `MatchingTest` |
| `innerJoinWith()`/`leftJoinWith()` | `JoinWithTest` |
| Polymorphic hasMany save strategies | `PolymorphicSaveTest` |
| `Entity::duplicate()` | `EntityDuplicateTest` |
| Date and time column types | `DateTimeTypesTest` |
| `get()` cache keys | `GetCacheKeyTest` |
| JSON columns (`updateAll()`, `decodeJson()`), `count()` of a `ResultSet` | `AppReportedBugsTest` |
| Enum: values, constants, every list, `filter()`/`except()`, `_text`, invalid values, `allowEmpty`, `errorMessage`, `getText()` | `EnumBehaviorTest` |
| Translate: current locale, fallback, a locale change within a request, saving and updating a translation, a field given by locale, ordering by the translated field, quotes | `TranslateBehaviorTest` |
| VersionedHistory: snapshot per save, JSON encoded once, nothing dirty, `skipSnapshot`, history order and options, restore, another entity's version, pruning, `changedBy` and audit options, a primary key other than `id` | `VersionedHistoryTest` |
| CounterCache: insert, delete, a row moved to another parent, scoped counters, `ignoreCounterCache`, no parent | `CounterCacheBehaviorTest` |
| Tree: nested set on insert, `children` (direct), `path`, `treeList`, `tree`, `childCount`, `hasChildren`, `getLevel`, moving a node, `moveUp`/`moveDown`, deleting a subtree, `recover()` | `TreeBehaviorTest` |

## Not covered yet

- Entity: accessors and mutators (`_getX`/`_setX`), virtual and hidden
  properties, `toArray()`/`jsonSerialize()`, nested errors, `extract()`,
  `getOriginal()`, `isTransient()`.
- Query: `cache()`, `mapReduce()`, `counter()`, subqueries in `select()` and
  conditions (some in `tests/Database/`), `innerJoinWith()` with a builder
  on nested associations.
- Table: `saveAll()`, `newEntities()`, `truncate()`, `touch()`, `insert()`
  and `update()` called directly (they ignore a `beforeSave` that returns
  false), a retried deadlock.
- Associations: hasOne save strategies, belongsToMany `replace`/`compare`
  with `_joinData`, `mutual`, `dynamic` targets, `bindingKey`, a finder on
  an association, adopting a submitted child id.
- Translate: context variants (`contextPrecedence`, `translatedField()`),
  `find('translations')`, polymorphic translation tables, `_locale` columns,
  `allowEmptyTranslations`.
- VersionedHistory: tracked associations (`ids`, `deep`), translations in
  the snapshot, restoring associations and translations.
- CounterCache: `finder`, closures, `ignoreDirty`.
- Tree: `scope`, `level`, `removeFromTree()`, `formatTreeList()` options,
  `existingNodeRequired`.
- Enum: the `config` and `database` strategies, `nested`, `translate`; the
  list is keyed by its name, not its `field` option.
- Proximity and Search behaviors: no test.
- Known limitations (see `nataphp-bugs.md` in the main checkout): a
  polymorphic belongsTo `notMatching()` with an entity ignores the negation;
  `Form\DataSet\Model` uses a fixed `id`.
