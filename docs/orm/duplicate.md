# Copying a record: `Entity::duplicate()`

`$entity->duplicate()` returns a new entity with the same values, ready to be
saved as a new record. The original entity is not changed.

```php
$product = $this->Products->get($id);
$copy = $product->duplicate();
$copy->set('code', $newCode);   // a unique value must change, see below
$this->Products->save($copy);
```

The copy:

- has no primary key and is new;
- has every value marked as changed, so `save()` inserts all of them, not only
  the ones a form changed afterwards;
- gets a new `created` time when saved, like any new record;
- never takes the place of an existing row. For a new entity without a primary
  key, `save()` normally looks for an existing row through the unique indexes
  (`matchUnique`). For a copy it does not: a repeated unique value (a `code`, a
  `slug`) fails as a duplicate key, and the original row is never overwritten.

## Associations

By default, no association is copied. The `associations` option lists those
to copy:

```php
$copy = $product->duplicate(['associations' => ['Pictures', 'Tags']]);
$copy = $product->duplicate(['associations' => ['*']]);
$copy = $product->duplicate(['associations' => ['Pictures', 'Pictures.Notes']]);
$copy = $product->duplicate(['associations' => ['Pictures.*']]);
$copy = $product->duplicate(['associations' => false]);   // the default
```

| Written | Means | When it is not loaded |
|---|---|---|
| `'Pictures'` | the pictures **must** be copied | throws: contain it in the find |
| `'*'` | the loaded associations are copied | skipped |
| `'Pictures.Notes'` | the pictures, and the notes of each one, must be copied | throws |
| `'Pictures.*'` | the pictures must be copied, with whatever of theirs is loaded | throws only for the pictures |

A name is an association alias of the entity's table. An unknown name throws
too, so a typo is never ignored. An association is copied as it was loaded:
if the find loaded only some pictures (a condition in `contain`), the copy
has only those.

What a copied association means depends on its type:

| Type | The copy |
|---|---|
| `belongsTo` (a category) | points to the same record. The record is never duplicated. |
| `belongsToMany` (tags) | is linked to the same records with new links. With `through`, the link's own data (a position) is copied. The linked records are not duplicated. |
| `hasMany`, `hasOne` (pictures, a spec) | gets a copy of each record, without its primary key; `save()` makes them belong to the copy. |

Since `belongsTo` and `belongsToMany` records are not duplicated, naming an
association below them (`'Tags.Products'`) throws.

`save($copy)` saves what was copied, nested levels included. Giving `save()`
an `associated` option replaces that, as for any entity.

### Files

A copied record that holds a file name (an upload) points to the same file.
If that file is later deleted through the copy, the original loses it too.
Copy the files yourself when the two records must be independent.

## In a form

Give the copy to the form instead of the record:

```php
$product = $this->Products->get($id);
if ($duplicate) {
    $product = $product->duplicate();
}
$form = $this->Form->get('Products', ['data' => $product]);
```

## Other methods

- `isDuplicate()`: whether the entity is a copy made by `duplicate()`.
- `duplicatedAssociations()`: the paths of the associations that were copied
  (`['Pictures', 'Pictures.Notes']`).

An entity without a table (`new Entity([...])`) is copied without its `id`.
Its associations cannot be copied.
