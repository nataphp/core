# Queries: conditions, associations, matching and joins

How to ask the ORM for records: conditions, finders, loading associations
(`contain`), filtering by them (`matching`) and sorting or selecting by them
(`innerJoinWith`). Every example here is covered by `tests/ORM/MatchingTest.php`
and `tests/ORM/JoinWithTest.php`.

NataPHP started as a derivative of CakePHP, and much of this reads like it,
but several behaviours differ: see [Differences from CakePHP](#differences-from-cakephp).

## Which one to use

| You want to… | Use | SQL |
|---|---|---|
| Load the associated records with each row | `contain('Comments')` | one extra `IN (…)` query per association, for all rows |
| Keep only the rows that have (or lack) associated records | `matching('Comments', fn)` / `notMatching()` | `WHERE Posts.id IN (SELECT post_id FROM comments …)` |
| Combine such filters with OR | `matching(['OR' => ['Posts', 'Comments']])`, `orMatching()` | `… IN (…) OR … IN (…)` |
| Sort, filter or select by a belongsTo/hasOne's columns | `innerJoinWith('Authors')` / `leftJoinWith()` | `JOIN authors Authors ON …` |

## Conditions

```php
$query = $this->Posts->find()
    ->where(['Posts.published' => 1])
    ->where(['Posts.created >=' => $since]);   // adds: published AND created
```

- `where()` **adds** to the conditions the query has, like `andWhere()`,
  including those a finder or `beforeFind` put there (since 1.2.0). Start
  over with `clearWhere()`. `having()` works the same way.
- `orWhere()` gives `(everything so far) OR (new)`: it escapes every scope set
  before it, a tenant or permission scope included. Group the alternatives
  instead: `->where(['OR' => [['a' => 1], ['b' => 2]]])`.
- `['field' => null]` is `IS NULL`, `['field !=' => null]` is `IS NOT NULL`;
  an empty `IN` list matches nothing (since 1.4.0). To mean "no filter",
  leave the key out: never pass null.
- `['field IS' => $value]` is `IS NULL` for null and `=` for any other
  value, `IS NOT` the same with `IS NOT NULL` and `<>`: one condition for a
  value that may be null (`'parent_id IS' => $parentId`).
- The operators: `=`, `!=` or `<>`, `<`, `<=`, `>`, `>=`, `LIKE`,
  `NOT LIKE`, `IN`, `NOT IN`, `BETWEEN`, `NOT BETWEEN` (with
  `[$from, $to]`), `IS`, `IS NOT`, in any case (`'name like'`, since 3.11).
  Any other text after the field throws an `InvalidArgumentException` (it
  was read as `=`): write such an expression as a raw string.
- Groups: `['OR' => […]]`, `['AND' => […]]` and `['NOT' => […]]` (since
  3.11), nested as deep as needed. A list inside a group is one condition
  with its own conditions joined by AND:
  `['OR' => [['a' => 1, 'b' => 2], ['c' => 3]]]` is `(a AND b) OR c`. As in
  SQL, `NOT (category = 'fruit')` is not true for a row whose category is
  NULL.
- A closure gets a `QueryExpression` and returns it, at the top or in a
  group (top level since 3.11):
  `->where(fn($exp) => $exp->gt('price', 10)->isNull('deleted'))`.
- A string at a numeric index is raw SQL: `['Posts.closed_at IS NULL', 'Posts.id' => 1]`.
- In `select()`, a string under a key is a **column**, checked and quoted:
  `select(['author' => 'Authors.name'])`. Any other string there throws (since
  3.11; it was bound as a value, so `'total' => 'SUM(price)'` selected the
  text "SUM(price)"), and the key must be a name. An expression is a
  function of `$query->func()`, a closure that returns SQL, or one string
  with its alias: `select(['SUM(Orders.total) AS total'])`. Never put request
  data in an unkeyed string or a closure: they are SQL.

## SQL functions: `$query->func()`

```php
$query = $this->Orders->find();
$func = $query->func();
$query->select([
    'Orders.customer_id',
    'orders' => $func->count(),
    'spent' => $func->coalesce($func->sum('Orders.total'), 0),
    'label' => $func->concat('Customers.name', $func->value(' – '), 'Customers.city'),
])
    ->innerJoinWith('Customers')
    ->where(['Orders.created >=' => $func->dateSub($func->now(), 30, 'days')])
    ->groupBy('Orders.customer_id')
    ->having(fn($exp) => $exp->gt($func->count(), 2))
    ->order($func->sum('Orders.total'), 'DESC');
```

- Each method returns a new, immutable `FunctionExpression`. It goes in
  `select()` (under its alias), as the value of a condition, on either side
  of the comparisons of a closure (`$exp->gt($expr, 2)`), and in
  `order($expr, 'DESC')`.
- Arguments: a string is a **column** (checked and quoted), a number, a
  boolean or null is bound, a text value is `$func->value('text')`, and an
  expression, a `QueryExpression` or a subquery is nested. No argument is
  ever written into the SQL as it was given.
- Functions: `count($column = '*', $distinct = false)`, `sum`, `avg`, `min`,
  `max`, `coalesce(...)`, `concat(...)`, `lower`, `upper`, `length`
  (characters), `trim($x, 'both'|'leading'|'trailing', $char = null)`,
  `substring($x, $start, $length = null)`, `locate($x, $substring)`,
  `round($x, $decimals)`, `abs`, `mod($a, $b)`, `greatest(...)`,
  `least(...)`, `now()`, `dateAdd($date, $amount, $unit)`,
  `dateSub($date, $amount, $unit)` (units `seconds` … `years`),
  `dateDiff($date1, $date2)` (days), `value($v)`, and `call('NAME', [...])`
  for any other function (the name is checked).
- Each server writes some of these its own way. The builder is chosen by
  the platform of the connection (`QueryFunction\MySql`,
  `QueryFunction\Sqlite`, the base `QueryFunction` for the others), and the
  base takes from Doctrine's platform what Doctrine already writes per
  server (`concat`, `length`, `trim`, `substring`, `locate`, `mod`, `now`,
  the dates). An application adds functions of its server with a subclass:
  `QueryFunction::register(MySQLPlatform::class, MyFunctions::class)`.

## Finders

`find('published', $options)` calls `findPublished(Query $query, array $options)`
on the table or one of its behaviors. Finders stack:
`->find('published')->find('forOrg', ['organization_id' => $id])`.

## Loading associations: `contain()`

```php
$posts = $this->Posts->find()->contain(['Authors', 'Comments', 'Comments.Authors']);
```

- Each association is loaded with one `IN (…)` query for all the rows of
  the result (in chunks of 1000 keys), not one query per row. A builder that
  sets `limit`, `offset` or `single`, or a `formatResults()`/`mapReduce()`,
  falls back to one query per row.
- Nesting with dots (`'Comments.Authors'`) or arrays
  (`['Comments' => ['Authors']]`) is the same (arrays since 2.0.0).
- A builder narrows or sorts the associated rows:
  `contain('Comments', fn($query) => $query->where(['Comments.approved' => 1]))`.
  The association option `sort` (or `order`) gives a default order, and its
  `conditions` apply in `contain()`, `matching()` and the joins alike
  (`matching()` and the joins ignored them before 3.11).
- The row of the junction table of a belongsToMany is in `_joinData` only
  when the association names its table with `through`
  (`belongsToMany('Tags', ['through' => 'PostTags'])`).
- A belongsTo or hasOne is an entity or `null` on the singular property
  (`$post->author`); a hasMany or belongsToMany is a `ResultSet`
  (iterable, `Countable`, `->toArray()`), never a plain array: do not cast it
  with `(array)`.
- `contain()` is a separate query: it cannot sort or filter the main rows by
  the association's columns. That is what `matching()` and `innerJoinWith()`
  are for.

## Filtering by associations: `matching()`

```php
// authors with at least one post
$authors->find()->matching('Posts');

// authors with an unpublished post
$authors->find()->matching('Posts', fn($query) => $query->where(['Posts.published' => 0]));

// authors without posts
$authors->find()->notMatching('Posts');
```

`matching()` is a condition, `Authors.id IN (SELECT author_id FROM posts …)`,
not a JOIN. So:

- each row comes back **once**, however many associated rows match;
  `count()` and pagination are right without `distinct()`;
- the associated table's columns are not in the result. To sort or select by
  them, use [`innerJoinWith()`](#joining-associations-innerjoinwith);
- it combines with `where()` like any other condition.

### Groups, alternatives and nesting

```php
// all must match (AND)
$authors->find()->matching(['Posts', 'Comments']);

// any may match (OR)
$authors->find()->matching(['OR' => ['Posts', 'Comments']]);

// OR with builders, dots and options inside the group
$authors->find()->matching(['OR' => [
    'Posts.Comments' => fn($query) => $query->where(['Comments.body' => 'nice']),
    'Comments' => ['builder' => fn($query) => $query->where(['Comments.flagged' => 1])],
]]);

// an alternative to what came before: has a post OR has a comment
$authors->find()->matching('Posts')->orMatching('Comments');

// has a post OR has no comment
$authors->find()->matching('Posts')->orNotMatching('Comments');

// nested: authors with a post that has a comment
$authors->find()->matching('Posts.Comments');
```

The `OR`/`AND` groups did not work in 2.0.0 to 3.8.3 (`Model "Authors" is not
associated with "OR"`); they work again from 3.9.0.

### An entity instead of a builder

```php
$posts->find()->matching('Tags', $tag);      // posts tagged with $tag
$posts->find()->notMatching('Tags', $tag);   // posts not tagged with it
```

### NULL foreign keys

From 3.9.0, `notMatching()` handles NULL on both sides:

- a comment with a NULL `author_id` no longer makes
  `$authors->find()->notMatching('Comments')` empty
  (`NOT IN (…, NULL)` is never true in SQL);
- a post with a NULL `author_id` is in `$posts->find()->notMatching('Authors')`:
  it has no author, so it does not match one.

## Joining associations: `innerJoinWith()`

```php
$posts->find()
    ->innerJoinWith('Authors')
    ->where(['Authors.active' => 1])
    ->order(['Authors.name' => 'ASC']);
// each $post->author is loaded from the same query
```

- `innerJoinWith()` leaves out the rows without an associated record;
  `leftJoinWith()` keeps them, with the property `null`.
- Extra conditions of the JOIN go in the second argument:
  `->innerJoinWith('Authors', ['Authors.active' => 0])`.
- The associated entity is set on the singular property, clean (nothing to
  save), as `contain()` would set it. There is no need to also `contain()` it.
- Only **belongsTo and hasOne** can be joined: they give one row per row, so
  the JOIN never repeats rows. A hasMany or belongsToMany throws a
  `LogicException`: filter by it with `matching()`, load it with `contain()`.
  A polymorphic belongsTo throws too (its table changes from row to row); a
  polymorphic hasOne is joined by model and association name.
- It works with `count()`, `first()`, an explicit `select()`, `contain()` and
  `matching()`.

## Primary keys

`Table::primaryKey()` is the key the class declares, or `id`:

```php
class Countries extends App {

    protected $_primaryKey = 'code';
}
```

It is never read from the database (since 3.9.0), and `get()`, `save()`,
`delete()` and every association use it. A table whose key is not `id` must
declare it. Associations need a key of one column: a composite key in an
associated table throws a `LogicException`.

## Polymorphic associations

One table can hold the rows of several tables and associations, e.g. a
`files` table for logos, covers and photos:

```php
$this->hasOne('Logo', [
    'className' => 'Files',
    'polymorphic' => true,
    'foreignKey' => 'attached_to_id',
    'foreignModel' => 'attached_to_model',
    'foreignAssociationName' => 'attached_to_association',
]);
$this->hasOne('Cover', [/* the same options */]);
```

- `foreignModel` holds the source table (`Restaurants`), and
  `foreignAssociationName` the association's name (`Logo`, `Cover`). With
  more than one association of the same table into `files`, always set
  `foreignAssociationName`: it is what tells `Logo` from `Cover`.
- From 3.9.0, `contain()`, `matching()`, `innerJoinWith()` and the save
  strategies filter by both columns. Before, `contain(['Logo', 'Cover'])`
  could give the same file to both, and saving a `dependent` hasMany
  (`Photos`) deleted the rows of its siblings (`Docs`).
- The ORM never deletes associated rows when a record is deleted: delete the
  files in `afterDelete()`.

## Differences from CakePHP

| | CakePHP | NataPHP |
|---|---|---|
| `matching()` | `INNER JOIN`; repeats rows of a hasMany; fields under `_matchingData` | `IN (subquery)`; each row once; no fields |
| OR between associations | not built in | `matching(['OR' => […]])`, `orMatching()`, `orNotMatching()` |
| Sort or select by a to-one association | `matching()` or `contain()` with the join strategy | `innerJoinWith()` / `leftJoinWith()`, which also load it |
| `innerJoinWith()` with a hasMany | allowed (repeats rows) | refused |
| Primary key | read from the schema | declared, or `id` |
| Default junction table of `belongsToMany('Tags')` on posts | `posts_tags` (alphabetical) | `post_tags` (singular source + target) |
| `where()` | adds | adds (replaced before 1.2.0) |
| `patchEntity()` | yes | no: `set()` the fields, or `fill()` with `$_fillable` |
| `select(['alias' => 'SQL'])` | an expression | a column only; an expression is `$query->func()`, a closure or `'SQL AS alias'` |
| `func()` | `FunctionsBuilder`, translated by the driver's compiler | a builder per server, the dialect from Doctrine's platform |
| `_joinData` of a belongsToMany | always | with `through` only |
