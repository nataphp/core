<?php
/**
 * NataPHP Framework.
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * Copyright (c) Cake Software Foundation, Inc. (http://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright   Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link        http://nataphp.com NataPHP Project
 * @since       NataPHP 1.0.0
 * @license     http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\ORM;

use Nata\Core\NataObject;
use Nata\Utility\Inflector;
use Nata\Collection\Collection;
use Nata\ORM\Behavior\Translate;
use Nata\ORM\Association\BelongsTo;
use Nata\ORM\Association\BelongsToMany;
use Nata\ORM\Association\HasMany;
use JsonSerializable;
use ArrayAccess;
use InvalidArgumentException;
use Traversable;

/**
 * Entities base class.
 * Extends functionality for application entities.
 */
class Entity extends NataObject implements JsonSerializable, ArrayAccess {

/**
 * Indicates whether or not this entity is transient.
 * Transient entities exist only at runtime and won't be persisted.
 * Useful as placeholder entities or temporary data holders.
 *
 * This flag can only be set via constructor options:
 *
 * ```php
 * $entity = new Entity(['name' => 'John Doe'], ['transient' => true]);
 * ```
 *
 * @var bool
 */
    protected $_isTransient = false;

/**
 * Holds all properties and their values for this entity.
 *
 * @var array
 */
    protected $_properties = [];

/**
 * Holds all properties names that are present.
 *
 * @var array
 */
    protected $_propertiesList = [];

/**
 * Enumerations.
 *
 * @var array
 */
    protected $_enumSets = [];

/**
 * Holds all properties that have been changed and their original values for this entity.
 *
 * @var array
 */
    protected $_original = [];

/**
 * Holds all properties names that are present in original.
 *
 * This allows
 *
 * @var array
 */
    protected $_originalList = [];

/**
 * Holds all values changes history in properties.
 *
 * @var array
 */
    protected $_changes = [];

/**
 * List of property names that **should** be included in JSON or Array
 * representations of this Entity.
 *
 * @var string|array
 */
    protected $_visible = '*';

/**
 * List of property names that should **not** be included in JSON or Array
 * representations of this Entity.
 *
 * @var array
 */
    protected $_hidden = [];

/**
 * List of computed or virtual fields that **should** be included in JSON or array
 * representations of this Entity. If a field is present in both _hidden and _virtual
 * the field will **not** be in the array/json versions of the entity.
 *
 * @var array
 */
    protected $_virtual = [];

/**
 * Holds the name of the class for the instance object.
 *
 * @var string
 */
    protected $_className;

/**
 * Holds a list of the properties that were modified or added after this object
 * was originally created.
 *
 * @var array
 */
    protected $_dirty = [];

/**
 * Holds a list of the properties that were modified but are persisted.
 *
 * @var array
 */
    protected $_cleaned = [];

/**
 * List of invalid fields and their data for errors upon validation/patching.
 *
 * @var array
 */
    protected $_invalid = [];

/**
 * Holds a cached list of methods that exist in the instanced class.
 *
 * @var array
 */
    protected static $_accessors = [];

/**
 * Indicates whether or not this entity is yet to be persisted.
 * Entities default to assuming they are new. You can use Table::persisted()
 * to set the new flag on an entity based on records in the database.
 *
 * @var bool
 */
    protected $_new = true;

/**
 * Indicates whether or not this entity was new and was persisted.
 *
 * @var bool
 */
    protected $_wasNew = false;

/**
 * Whether this entity is a copy made by duplicate(): save() inserts it and never
 * looks for an existing row by its unique indexes.
 *
 * @var bool
 */
    protected $_duplicate = false;

/**
 * Paths of the associations copied by duplicate() (`Pictures`, `Pictures.Notes`).
 *
 * @var array
 */
    protected $_duplicatedAssociations = [];

/**
 * List of errors per field as stored in this object.
 *
 * @var array
 */
    protected $_errors = [];

/**
 * Allowlist of properties that may be bulk-assigned via {@see fill()}.
 *
 * Only properties named here (or '*' to allow all) will be written when
 * fill() is called with untrusted data such as request input. An empty
 * array (the default) means nothing is fillable — every entity must
 * explicitly declare what it accepts.
 *
 * {@see set()} bypasses this list entirely and is reserved for the ORM and
 * internal service code.
 *
 * ### Example
 *
 * ```php
 * protected $_fillable = ['title', 'description', 'start_time', 'end_time'];
 * ```
 *
 * @var array<string, bool>|string[]
 */
    protected $_fillable = [];

/**
 * The alias of the repository this entity came from.
 *
 * @var string
 */
    protected $_registryAlias;


/**
 * Constructor.
 *
 * @param array $properties Array of properties
 * @param array $options Entity options
 */
    public function __construct(array $properties = [], array $options = []) {
        $options += [
            'transient' => null,
            'useSetters' => true,
            'markClean' => false,
            'markNew' => true,
            'guard' => false,
            'source' => null,
            'validate' => false,
            'enum' => []
        ];

        $this->_className = get_class($this);
        $this->_enumSets = $options['enum'];

        // A list of names (['title', 'body']) is the same as a map of names to true
        if ($this->_fillable && array_is_list($this->_fillable)) {
            $this->_fillable = array_fill_keys($this->_fillable, true);
        }

        if (!empty($options['source'])) {
            $this->source($options['source']);
        }

        $this->_new = $options['markNew'];
        $this->_wasNew = $options['markNew'];

        // For BC
        if (isset($options['isVirtual'])) {
            $options['transient'] = $options['isVirtual'];
        }
        if ($options['transient'] !== null) {
            $this->_isTransient = $options['transient'];
        }

        if (empty($properties)) {
            return;
        }

        if ($options['useSetters'] === false) {
            $this->_properties = $properties;
            $this->_propertiesList = array_flip(array_keys($properties));
        } else {
            $this->set($properties, [
                'setter' => $options['useSetters'],
                'guard' => $options['guard']
            ]);
        }

        if ($options['markClean']) {
            $this->clean();
            $this->_cleaned = [];
        }

    }

/**
 * Magic getter to access properties that have been set in this entity
 *
 * @param string $property Name of the property to access
 * @return mixed
 */
    public function &__get($property) {
        return $this->get($property);
    }

/**
 * Magic setter to add or edit a property in this entity
 *
 * @param string $property The name of the property to set
 * @param mixed $value The value to set to the property
 * @return void
 */
    public function __set($property, $value) {
        $this->set($property, $value);
    }

/**
 * Returns whether this entity contains a property named $property
 * regardless of if it is empty.
 *
 * @param string $property The property to check.
 * @return bool
 * @see \Nata\ORM\Entity::has()
 */
    public function __isset($property) {
        return $this->has($property);
    }

/**
 * Removes a property from this entity
 *
 * @param string $property The property to unset
 * @return void
 */
    public function __unset($property) {
        $this->unsetProperty($property);
    }

/**
 * Sets property(ies) inside this entity.
 *
 * ### Example:
 *
 * ``$entity->set('name', 'Andrew');``
 *
 * It is also possible to mass-assign multiple properties to this entity
 * with one call by passing a hashed array as properties in the form of
 * property => value pairs
 *
 * ### Example:
 *
 * ```
 * $entity->set(['name' => 'andrew', 'id' => 1]);
 * echo $entity->name // prints andrew
 * echo $entity->id // prints 1
 * ```
 *
 * Some times it is handy to bypass setter functions in this entity when assigning
 * properties. You can achieve this by disabling the `setter` option using the
 * `$options` parameter:
 *
 * ```
 * $entity->set('name', 'Andrew', ['setter' => false]);
 * $entity->set(['name' => 'Andrew', 'id' => 1], ['setter' => false]);
 * ```
 *
 * Mass assignment should be treated carefully when accepting user input, by default
 * entities will guard all fields when properties are assigned in bulk. You can disable
 * the guarding for a single set call with the `guard` option:
 *
 * ```
 * $entity->set(['name' => 'Andrew', 'id' => 1], ['guard' => true]);
 * ```
 *
 * You do not need to use the guard option when assigning properties individually:
 *
 * ```
 * // No need to use the guard option.
 * $entity->set('name', 'Andrew');
 * ```
 *
 * @param string|array $property the name of property to set or a list of
 *  properties with their respective values
 * @param mixed $value The value to set to the property or an array if the
 *  first argument is also an array, in which case will be treated as $options
 * @param array $options options to be used for setting the property. Allowed option
 *  keys are `setter` and `guard`
 * @return $this
 */
    public function set(string|array $property, mixed $value = null, array $options = []) {
        $options += ['setter' => true, 'guard' => false];

        if (is_string($property)) {
            $options['guard'] = false;
            $this->___setProperty($property, $value, $options);
            return $this;
        }

        if (is_array($value)) {
            $options = $value + $options;
        }

        foreach ($property as $p => $value) {
            $this->___setProperty($p, $value, $options);
        }

        return $this;
    }

/**
 * Sets a single property inside this entity.
 *
 * @param string $property the name of property to set or a list of
 *  properties with their respective values
 * @param mixed $value The value to set to the property or an array if the
 *  first argument is also an array, in which case will be treated as $options
 * @param array $options options to be used for setting the property. Allowed option
 *  keys are `setter` and `guard`
 * @return bool
 * @throws \InvalidArgumentException
 */
    private function ___setProperty($p, $value, array $options) {
        if ($p === '') {
            throw new InvalidArgumentException('Cannot set an empty property');
        } elseif (is_int($p)) {
            throw new InvalidArgumentException('Cannot set and integer property');
        }

        if ($options['guard'] === true && !$this->fillable($p)) {
            return false;
        }

        // Translate enum values to text
        if ($value !== null && $this->_enumSets && isset($this->_enumSets[$p])) {
            $txtProp = $p . '_text';
            $enum = $this->_enumSets[$p];
            if ($value === '' && $enum->allowEmpty()) {
                // nothing chosen: no value and no text
            } elseif (!$enum->isValid($value)) {
                $this->errors($p, $enum->errorMessage() ?? sprintf(
                    'Value "%s" is invalid. Valid values: "%s".',
                    $value,
                    implode('", "', array_keys($enum->get()))
                ));
                return false;
            }

            if ($item = $enum->get($value)) {
                $this->_properties[$txtProp] = $item->text;
                $this->_propertiesList[$txtProp] = 1;
                $this->_virtual[] = $txtProp;
            }
        }

        $originalExists = isset($this->_originalList[$p]);

        // If is new, is always dirty, otherwise
        // check if value as changed from the original
        // @todo Deeper smarter check for changes on the value (Entity->dirty() check, etc)
        $isDirty = $this->isNew()
            || !$originalExists
            || $this->_original[$p] !== $value;

        $this->dirty($p, $isDirty);

        if ($options['setter']) {
            $accessor = static::_accessor($p, 'set');
            if ($accessor) {
                $value = $this->{$accessor}($value);
            }
        }

        if (isset($this->_propertiesList[$p]) && $this->_properties[$p] !== $value) {
            if (!$originalExists) {
                $this->_original[$p] = $this->_properties[$p];
                $this->_originalList[$p] = 1;
            }

            $this->_changes[$p] = $value;
        }

        $this->_properties[$p] = $value;
        $this->_propertiesList[$p] = 1;

        return true;
    }

/**
 * Returns the value of a property by name.
 *
 * @param string $property the name of the property to retrieve
 * @return mixed
 * @throws \InvalidArgumentException if an empty property name is passed
 */
    public function &get(string $property) {
        if (strlen($property) === 0) {
            throw new InvalidArgumentException('Cannot get an empty property');
        }

        $value = null;
        if (isset($this->_propertiesList[$property])) {
            $value =& $this->_properties[$property];
        }

        $accessor = static::_accessor($property, 'get');
        if ($accessor) {
            $value = $this->{$accessor}($value);
        }

        return $value;
    }

/**
 * Returns the entity containing the translated fields for this object and for
 * the specified language. If the translation for the passed language is not
 * present, a new empty entity will be created so that values can be added to
 * it.
 *
 * @param string $language Language to return entity for.
 * @return \Nata\ORM\Entity|$this
 */
    public function translation(string $language) {
        if ($language === $this->get('_locale')) {
            return $this;
        }

        $i18n = $this->get('_translations');
        $created = false;
        if (empty($i18n)) {
            $translations = $this->loadModel($this->source())->I18n->of($this);

            $className = static::class;
            foreach ($translations as $translation) {
                // Context variants are not canonical translations. Letting one in here would
                // overwrite the neutral value and see it written back as the canonical one.
                // A null means the table has no context column, so nothing is filtered.
                $context = $translation->get('context');
                if ($context !== null && $context !== Translate::NEUTRAL_CONTEXT) {
                    continue;
                }

                $locale = $translation->get('locale');
                $field = $translation->get('field');
                if (!isset($i18n[$locale])) {
                    $i18n[$locale] = new $className([], [
                        'markClean' => true
                    ]);
                }

                $i18n[$locale]
                    ->set($field, $translation->get('content'))
                    ->dirty($field, false);
            }
            $created = true;
        }

        if (!isset($i18n[$language]) || empty($i18n[$language]) || !($i18n[$language] instanceof Entity)) {
            $className = static::class;
            $props = [];
            if (isset($i18n[$language]) && is_array($i18n[$language])) {
                $props = $i18n[$language];
            }
            $i18n[$language] = new $className($props);
            $created = true;
        }

        if ($created) {
            $this->set('_translations', $i18n);
        }

        // Assume the user will modify any of the internal translations, helps with saving
        $this->dirty('_translations', true);

        return $i18n[$language];
    }

/**
 * Get a translated field resolved against the runtime facts the caller knows about.
 *
 * The context bag carries whatever the caller happens to know - the gender of the person a
 * label refers to, for instance - and the stored data decides whether anything varies on it.
 * The canonical translation is returned whenever the entity has no translation support, the
 * translation table has no context column, or nothing matches, so this is safe to call on
 * any entity and stays a no-op until variants are actually authored.
 *
 * @param string $field Translated field name.
 * @param string|array $context Context bag: an "axis:value" token, a list of tokens, or an axis => value map.
 * @return mixed Variant content when one matches, otherwise the canonical field value.
 */
    public function translated(string $field, $context = []) {
        $value = $this->get($field);

        if (empty($context) || !$this->source()) {
            return $value;
        }

        $table = $this->loadModel($this->source());
        if (!$table->hasBehavior('Translate')) {
            return $value;
        }

        $variant = $table->translatedField($this, $field, $context);

        return $variant === null ? $value : $variant;
    }

/**
 * Returns the value of an original property by name.
 *
 * @param string $property the name of the property for which original value is retrieved.
 * @return mixed
 * @throws \InvalidArgumentException if an empty property name is passed.
 */
    public function getOriginal($property) {
        if (!strlen((string)$property)) {
            throw new InvalidArgumentException('Cannot get an empty property');
        }

        if (isset($this->_originalList[$property])) {
            return $this->_original[$property];
        }

        return $this->get($property);
    }

/**
 * Returns whether this entity contains a property named $property
 * regardless of if it is empty.
 *
 * ### Example:
 *
 * ```
 * $entity = new Entity(['id' => 1, 'name' => null]);
 * $entity->has('id'); // true
 * $entity->has('name'); // false
 * $entity->has('last_name'); // false
 * ```
 *
 * When checking multiple properties. All properties must not be null
 * in order for true to be returned.
 *
 * @param string|array $property The property or properties to check.
 * @return bool
 */
    public function has($property) {
        foreach ((array)$property as $prop) {
            if ($this->get($prop) === null) {
                return false;
            }
        }
        return true;
    }

/**
 * Returns a new entity with this entity's values, to save as a new record.
 *
 * The copy has no primary key, is new, and has every value marked as changed,
 * so save() inserts all of them. It never takes the place of an existing row
 * through a unique index: a repeated unique value fails as a duplicate key.
 * The original entity is not changed.
 *
 * ### Options
 *
 * - `associations`: which loaded associations go with the copy (default `false`,
 *   none). A list of names: `['Pictures']` copies them and throws when they are
 *   not loaded; `'*'` copies the loaded ones; dots reach the associations of an
 *   association (`'Pictures.Tags'`, `'Pictures.*'`).
 *
 * By association type:
 *
 * - belongsTo: the copy points to the same record (it is never duplicated).
 * - belongsToMany: the copy is linked to the same records (the links are new,
 *   the linked records are not duplicated).
 * - hasMany, hasOne: each record is duplicated and belongs to the copy.
 *
 * ```
 * $copy = $entity->duplicate();
 * $copy = $entity->duplicate(['associations' => ['Pictures', 'Tags']]);
 * $copy = $entity->duplicate(['associations' => ['*', 'Pictures.*']]);
 * ```
 *
 * @param array $options Options
 * @return static
 * @throws \InvalidArgumentException When an association is unknown or not loaded
 */
    public function duplicate(array $options = []) {
        $options += ['associations' => false];

        return $this->_duplicateWith(static::_associationTree($options['associations']));
    }

/**
 * Whether this entity is a copy made by duplicate().
 *
 * @return bool
 */
    public function isDuplicate(): bool {
        return $this->_duplicate;
    }

/**
 * Paths of the associations duplicate() copied into this entity (`Pictures`,
 * `Pictures.Notes`): save() saves them when it is given no `associated` option.
 *
 * @return array
 */
    public function duplicatedAssociations(): array {
        return $this->_duplicatedAssociations;
    }

/**
 * Turns the associations option into a tree: `['Pictures', 'Pictures.*']`
 * gives `['Pictures' => ['*' => []]]`.
 *
 * @param mixed $associations The option
 * @return array
 * @throws \InvalidArgumentException
 */
    protected static function _associationTree($associations): array {
        if ($associations === false || $associations === null) {
            return [];
        }
        if (is_string($associations)) {
            $associations = [$associations];
        }
        if (!is_array($associations)) {
            throw new InvalidArgumentException('duplicate(): "associations" is false or a list of association names.');
        }

        $tree = [];
        foreach ($associations as $path) {
            if (!is_string($path) || $path === '') {
                throw new InvalidArgumentException('duplicate(): "associations" is false or a list of association names.');
            }
            $names = explode('.', $path);
            $last = count($names) - 1;
            $node = &$tree;
            foreach ($names as $i => $name) {
                if ($name === '' || ($name === '*' && $i !== $last)) {
                    throw new InvalidArgumentException(sprintf('duplicate(): "%s" is not an association path ("*" only at the end).', $path));
                }
                $node[$name] = $node[$name] ?? [];
                $node = &$node[$name];
            }
            unset($node);
        }

        return $tree;
    }

/**
 * Builds the copy for an association tree.
 *
 * @param array $tree Associations to copy, from _associationTree()
 * @return static
 */
    protected function _duplicateWith(array $tree) {
        $alias = $this->_registryAlias;
        $table = $alias ? TableRegistry::get($alias) : null;
        if ($table === null && $tree) {
            throw new InvalidArgumentException(sprintf(
                'duplicate(): %s has no table (source), so its associations cannot be copied.',
                static::class
            ));
        }

        // Association of each property, under its name (and the singular one of lists)
        $byProperty = [];
        if ($table !== null) {
            $registry = $table->associations();
            foreach ($registry->get() as $name) {
                $association = $registry->get($name);
                $byProperty[$association->propertyName()] = $association;
                if ($association instanceof HasMany || $association instanceof BelongsToMany) {
                    $byProperty[$association->singularPropertyName()] = $association;
                }
            }
        }
        $primaryKeys = $table !== null ? (array)$table->primaryKey() : ['id'];

        $copy = new static([], [
            'source' => $alias,
            'markNew' => true,
            'enum' => $this->_enumSets
        ]);
        $copy->_duplicate = true;

        foreach ($this->_properties as $property => $value) {
            if (in_array($property, $primaryKeys, true) || in_array($property, $this->_virtual, true)
                || isset($byProperty[$property])) {
                continue;
            }
            if (is_object($value) && !($value instanceof Entity) && !($value instanceof Traversable)) {
                $value = clone $value;
            }
            $copy->set($property, $value, ['guard' => false, 'setter' => false]);
        }

        // The associations named, then the loaded ones of '*'
        $copied = [];
        $paths = [];
        foreach ($tree as $name => $children) {
            if ($name === '*') {
                continue;
            }
            if (!$table->associations()->has($name)) {
                throw new InvalidArgumentException(sprintf(
                    'duplicate(): "%s" is not an association of %s.', $name, $table->registryAlias()
                ));
            }
            $association = $table->associations()->get($name);
            $property = $this->_loadedProperty($association);
            if ($property === null) {
                throw new InvalidArgumentException(sprintf(
                    'duplicate(): the association "%s" of %s is not loaded: contain it in the find before duplicate().',
                    $association->getName(), $table->registryAlias()
                ));
            }
            $paths[] = $copy->_copyAssociation($association, $property, $this->_properties[$property], $children);
            $copied[$property] = true;
        }
        if (isset($tree['*'])) {
            foreach ($byProperty as $property => $association) {
                if (isset($copied[$property]) || !isset($this->_propertiesList[$property])) {
                    continue;
                }
                $paths[] = $copy->_copyAssociation($association, $property, $this->_properties[$property], $tree['*']);
                $copied[$property] = true;
            }
        }
        $copy->_duplicatedAssociations = array_values(array_unique(array_merge([], ...$paths)));

        return $copy;
    }

/**
 * Name of the property where an association is loaded, or null.
 *
 * @param \Nata\ORM\Association $association Association
 * @return string|null
 */
    protected function _loadedProperty(Association $association): ?string {
        $property = $association->propertyName();
        if (isset($this->_propertiesList[$property])) {
            return $property;
        }
        if ($association instanceof HasMany || $association instanceof BelongsToMany) {
            $singular = $association->singularPropertyName();
            if (isset($this->_propertiesList[$singular])) {
                return $singular;
            }
        }

        return null;
    }

/**
 * Sets on this copy the copy of a loaded association.
 *
 * @param \Nata\ORM\Association $association Association
 * @param string $property Property where it is loaded
 * @param mixed $value Loaded value
 * @param array $children Associations of its records to copy
 * @return array Paths copied: the association's name and those below it
 * @throws \InvalidArgumentException When associations below a belongsTo or belongsToMany are named
 */
    protected function _copyAssociation(Association $association, string $property, $value, array $children): array {
        $name = $association->getName();
        $records = $association instanceof BelongsTo || $association instanceof BelongsToMany;
        $named = array_diff(array_keys($children), ['*']);
        if ($records && $named) {
            throw new InvalidArgumentException(sprintf(
                'duplicate(): "%s" is a %s: the copy points to the same records, so there is nothing to copy in "%s.%s".',
                $association->getName(),
                $association instanceof BelongsTo ? 'belongsTo' : 'belongsToMany',
                $association->getName(),
                reset($named)
            ));
        }

        if ($value === null || $association instanceof BelongsTo) {
            if ($value !== null) {
                $this->set($property, $value, ['guard' => false, 'setter' => false]);
            }
            return [$name];
        }

        $paths = [$name];
        $copyOne = function ($record) use ($association, $children, $name, &$paths) {
            if (!$record instanceof Entity) {
                return $record;
            }
            if ($association instanceof BelongsToMany) {
                // Same record, new link: the join data loses its key and the copy's id
                $record = clone $record;
                $joinData = $record->_properties['_joinData'] ?? null;
                if ($joinData instanceof Entity) {
                    $joinData = $joinData->_duplicateWith([]);
                    $joinData->unsetProperty($association->foreignKey());
                    $record->_properties['_joinData'] = $joinData;
                }
                return $record;
            }

            // hasMany, hasOne: a new record that save() gives to the copy
            $record = $record->_duplicateWith($children);
            $record->unsetProperty($association->foreignKey());
            foreach ($record->_duplicatedAssociations as $path) {
                $paths[] = $name . '.' . $path;
            }
            return $record;
        };

        if ($value instanceof Entity) {
            $value = $copyOne($value);
        } elseif ($value instanceof Collection) {
            $value = new Collection(array_map($copyOne, $value->toArray()));
        } elseif (is_array($value)) {
            $value = array_map($copyOne, $value);
        }

        $this->set($property, $value, ['guard' => false, 'setter' => false]);

        return array_values(array_unique($paths));
    }

/**
 * Removes a property or list of properties from this entity.
 *
 * ### Examples:
 *
 * ```
 * $entity->unsetProperty('name');
 * $entity->unsetProperty(['name', 'last_name']);
 * ```
 *
 * @param string|array $property The property to unset.
 * @return $this
 */
    public function unsetProperty(string|array $property): self {        foreach ((array)$property as $p) {
            unset($this->_properties[$p]);
            unset($this->_propertiesList[$p]);
            unset($this->_dirty[$p]);
            unset($this->_cleaned[$p]);
            unset($this->_changes[$p]);
        }
        return $this;
    }

/**
 * Get/Set the virtual properties on this entity.
 *
 * If the properties argument is null, the currently virtual properties
 * will be returned. Otherwise the virtual properties will be set.
 *
 * @param string|array $properties Either an array of properties to treat as virtual or null to get properties
 * @param bool $merge Whether to merge with or override existing virtual properties
 * @return array|$this
 */
    public function virtualProperties(string|array|null $properties = null, bool $merge = false): array|self {
        if ($properties === null) {
            return $this->_virtual;
        }

        if ($this->_virtual && $this->_visible !== '*') {
            $this->_visible = array_diff($this->_visible, $this->_virtual);
        }

        $this->_virtual = $merge === true ?
            array_unique(array_merge($this->_virtual, (array)$properties)) : (array)$properties;

        return $this;
    }

/**
 * Get the list of visible properties.
 *
 * The list of visible properties is all standard properties
 * plus virtual properties minus hidden properties.
 *
 * @param string|array $properties Either an array of properties to treat as visible or null to get properties
 * @param bool $merge Whether to merge with or override existing visible properties
 * @return $this|array Instance or list of properties that are 'visible' in all
 *     representations.
 */
    public function visibleProperties(string|array|null $properties = null, bool $merge = false): array|self {
        $propsList = array_merge(array_keys($this->_properties), $this->_virtual);

        if ($properties === null) {
            $properties = $this->_visible;
            if ($properties === '*') {
                $properties = array_diff($propsList, $this->_hidden);
            }
            return $properties;
        }

        if ($properties !== '*') {
            $properties = (array)$properties;
            if ($merge && $this->_visible !== '*') {
                $properties = array_merge($this->_visible, $properties);
            }

            // Intersect with properties that exist to ensure non existing properties are visible.
            $properties = array_unique(array_intersect($propsList, $properties));
        }

        $this->_visible = $properties;
        $this->_hidden = $properties === '*' ? [] : array_diff($propsList, $properties);

        return $this;
    }

/**
 * Get/Set the hidden properties on this entity.
 *
 * If the properties argument is null, the currently hidden properties
 * will be returned. Otherwise the hidden properties will be set.
 *
 * @param string|array $properties Either an array of properties to hide or null to get properties
 * @param bool $merge Whether to merge with or override existing hidden properties
 * @return array|$this
 */
    public function hiddenProperties(string|array|null $properties = null, bool $merge = false): array|self {
        if ($properties === null) {
            return array_diff(array_keys($this->_properties), $this->visibleProperties());
        }

        if ($properties === '*') {
            $this->_visible = [];
        } else {
            $properties = (array)$properties;
            if ($merge) {
                $properties = array_merge($this->_hidden, $properties);
            }

            if ($this->_visible === '*') {
                $this->_visible = $this->visibleProperties();
            }

            $this->_visible = array_diff($this->_visible, $properties);
        }
        return $this;
    }

/**
 * Returns an array with all the properties that have been set
 * to this entity
 *
 * This method will recursively transform entities assigned to properties
 * into arrays as well.
 *
 * If a circular reference is detected, the result will
 * contain a '__circular_ref__' key with the value '[Circular: <class>#<id>]'.
 *
 * @return array
 */
    public function toArray(): array {
        static $infiniteLoopGuard = [];

        $selfId = spl_object_id($this);
        if (isset($infiniteLoopGuard[$selfId])) {
            return ['__circular_ref__' => sprintf('[Circular: %s#%s]', $this->source() ?? get_class($this), $this->get('id') ?? $selfId)];
        }
        $infiniteLoopGuard[$selfId] = true;

        $result = [];
        foreach ($this->visibleProperties() as $property) {
            $value = $this->get($property);
            if ($value instanceof Collection) {
                $value = $value->toArray();
            }

            if (is_array($value) && reset($value) instanceof Entity) {
                $result[$property] = [];
                foreach ($value as $k => $entity) {
                    if ($entity instanceof Entity) {
                        $result[$property][$k] = $entity->toArray();
                    }
                }
            } elseif ($value instanceof Entity || $value instanceof Collection) {
                $result[$property] = $value->toArray();
            } else {
                $result[$property] = $value;
            }
        }

        unset($infiniteLoopGuard[$selfId]);

        return $result;
    }

/**
 * Returns the properties that will be serialized as JSON
 *
 * @return array
 */
    public function jsonSerialize(): mixed {
        return $this->toArray();
    }

/**
 * Implements isset($entity);
 *
 * @param mixed $offset The offset to check.
 * @return bool Success
 */
    public function offsetExists(mixed $offset): bool {
        return $this->has($offset);
    }

/**
 * Implements $entity[$offset];
 *
 * @param mixed $offset The offset to get.
 * @return mixed
 */
    public function &offsetGet(mixed $offset): mixed {
        return $this->get($offset);
    }

/**
 * Implements $entity[$offset] = $value;
 *
 * @param mixed $offset The offset to set.
 * @param mixed $value The value to set.
 * @return void
 */
    public function offsetSet($offset, $value): void {
        $this->set($offset, $value);
    }

/**
 * Implements unset($result[$offset);
 *
 * @param mixed $offset The offset to remove.
 * @return void
 */
    public function offsetUnset($offset): void {
        $this->unsetProperty($offset);
    }

/**
 * Fetch accessor method name.
 * Accessor methods (available or not) are cached in $_accessors
 *
 * @param string $property the field name to derive getter name from
 * @param string $type the accessor type ('get' or 'set')
 * @return string method name or empty string (no method available)
 */
    protected static function _accessor(string $property, string $type): string {
        $class = static::class;
        if (isset(static::$_accessors[$class][$type][$property])) {
            return static::$_accessors[$class][$type][$property];
        }

        if (!empty(static::$_accessors[$class])) {
            return static::$_accessors[$class][$type][$property] = '';
        }

        if ($class === Entity::class) {
            return '';
        }

        foreach (get_class_methods($class) as $method) {
            $prefix = substr($method, 1, 3);
            if ($method[0] !== '_' || ($prefix !== 'get' && $prefix !== 'set')) {
                continue;
            }
            $field = lcfirst(substr($method, 4));
            $snakeField = Inflector::underscore($field);
            $titleField = ucfirst($field);
            static::$_accessors[$class][$prefix][$snakeField] = $method;
            static::$_accessors[$class][$prefix][$field] = $method;
            static::$_accessors[$class][$prefix][$titleField] = $method;
        }

        if (!isset(static::$_accessors[$class][$type][$property])) {
            static::$_accessors[$class][$type][$property] = '';
        }

        return static::$_accessors[$class][$type][$property];
    }

/**
 * Returns an array with the requested properties
 * stored in this entity, indexed by property name
 *
 * @param array $properties list of properties to be returned
 * @param bool $onlyDirty Return the requested property only if it is dirty
 * @return array
 */
    public function extract(array $properties, bool $onlyDirty = false) {
        $result = [];
        foreach ($properties as $property) {
            if ($onlyDirty === false || $this->isDirty($property)) {
                $result[$property] = $this->get($property);
            }
        }
        return $result;
    }

/**
 * Returns an array with the requested original properties
 * stored in this entity, indexed by property name.
 *
 * @param array $properties List of properties to be returned
 * @param bool $changedOnly return properties that have been modified since
 *  the entity was built. Unchanged properties will be omitted.
 * @return array
 */
    public function extractOriginal(array $properties, bool $changedOnly = false) {
        $result = [];
        foreach ($properties as $property) {
            $original = $this->getOriginal($property);
            if ($changedOnly && $original === $this->get($property)) {
                continue;
            }
            $result[$property] = $original;
        }
        return $result;
    }

/**
 * Sets the dirty status of a single property. If called with no second
 * argument, it will return whether the property was modified or not
 * after the object creation.
 *
 * When called with no arguments it will return whether or not there are any
 * dirty property in the entity
 *
 * @param string $property the field to set or check status for
 * @param null|bool $isDirty true means the property was changed, false means
 * it was not changed and null will make the function return current state
 * for that property
 * @return bool|$this whether the property was changed or not
 */
    public function dirty($property = null, $isDirty = null) {
        if ($this->isTransient()) {
            return false;
        }

        if (func_num_args() === 0) {
            return array_keys($this->_dirty);
        }

        if ($isDirty === null) {
            return isset($this->_dirty[$property]);
        } elseif ($isDirty === false) {
            // Is dirty? If so, set as cleaned.
            if (isset($this->_dirty[$property])) {
                $this->_cleaned[$property] = true;
            }
            unset($this->_dirty[$property]);
        } elseif ($isDirty === true) {
            $this->_dirty[$property] = true;
            unset($this->_cleaned[$property]);
            unset($this->_errors[$property]);
        }

        return $this;
    }

/**
 * It will return whether or not there are any
 * dirty property in the entity.
 *
 * If called with argument, it will return whether the property was modified or not
 * after the object creation.
 *
 * @param string $property the field to set or check status for
 * @return bool whether the given property or entity is dirty or not
 */
    public function isDirty($property = null) {
        if (func_num_args() === 0) {
            return !empty($this->_dirty);
        }
        return $this->dirty($property);
    }

/**
 * Sets the entire entity as clean, which means that it will appear as
 * no properties being modified or added at all.
 * This is an useful call for an initial object hydration.
 *
 * @return void
 */
    public function clean() {
        $this->_cleaned = $this->_dirty;
        $this->_dirty = [];
        $this->_errors = [];
        $this->_original = [];
        $this->_originalList = [];
    }

/**
 * If called with property argument, it will return whether the property was modified previously to being saved
 * or not after the object being cleaned.
 *
 * When called with no arguments it will return whether or not there are any
 * previously cleaned property in the entity.
 *
 * @param string $property the field to set or check status for
 * @return array|bool If property is not provided, returns all cleaned properties.
 */
    public function cleaned(?string $property = null) {
        if (func_num_args() === 0) {
            return array_keys($this->_cleaned);
        }
        return isset($this->_cleaned[$property]);
    }

/**
 * Returns whether or not this entity has already been persisted.
 * This method can return null in the case there is no prior information on
 * the status of this entity.
 *
 * If called with a boolean it will set the known status of this instance,
 * true means that the instance is not yet persisted in the database, false
 * that it already is.
 *
 * @param bool $new true if it is known this instance was persisted
 * @return bool|$this Whether or not the entity has been persisted.
 */
    public function isNew(?bool $new = null) {
        if ($new === null) {
            return $this->_new;
        }

        if ($new) {
            foreach ($this->_properties as $k => $p) {
                $this->_dirty[$k] = true;
            }
        }

        // Set flag that this entity was set as new at some point
        if ($this->_wasNew === false && (($new === false && $this->_new === true) || $new === true)) {
            $this->_wasNew = true;
        }

        $this->_new = $new;

        return $this;
    }

/**
 * Returns whether or not this entity was new at some point during runtime and as since been persisted.
 *
 * @param bool|null $wasNew true if it is known this instance was persisted
 * @return bool Whether or not the entity was new during runtime and has now been persisted.
 */
    public function wasNew(?bool $wasNew = null) {
        if ($wasNew === null) {
            return $this->_wasNew;
        }

        $this->_wasNew = $wasNew;

        return $this;
    }

/**
 * This method is very similar to dirty(), but it will check
 * if property value changed $to a different value.
 *
 * @param string $property the field to set or check status for
 * @param mixed $to Value to which it changed to
 * @param mixed $from Value to which it changed from
 * @return boolean Whether the property was changed or not
 */
    public function hasChanged($p = null, $to = null, $from = null) {
        if ($p === false) {
            $this->_changes = [];
            return;
        }

        if ($p === null) {
            return !empty($this->_changes);
        }

        $argsCount = func_num_args();
        if ($argsCount > 0 && isset($this->_changes[$p])) {
            $changedTo = isset($this->_propertiesList[$p]) && $this->_properties[$p] === $to;
            switch ($argsCount) {
                case 1:
                    return true;
                case 2:
                    return $changedTo;
                case 3:
                    return $changedTo && in_array($from, (array)$this->_changes[$p], true);
            }

        }

        return false;
    }

/**
 * This method is very similar to dirty(), but it will check
 * if property value changed $to a different value.
 *
 * @param string $property the field to set or check status for
 * @param mixed $to Value to which it changed to
 * @param mixed $from Value to which it changed from
 * @return boolean Whether the property was changed or not
 * @deprecated Use hasChanged() instead
 */
    public function changed($p = null, $to = null, $from = null) {
        switch (func_num_args()) {
            case 1:
                return $this->hasChanged($p);
            case 2:
                return $this->hasChanged($p, $to);
            case 3:
                return $this->hasChanged($p, $to, $from);
        }
    }

/**
 * Bulk-assign properties from untrusted input (e.g. request data).
 *
 * Only properties listed in {@see $_fillable} are written; all others are
 * silently ignored. Use {@see set()} when you control the data and do not
 * need the allowlist enforced (ORM hydration, service layer).
 *
 * ### Example
 *
 * ```php
 * $entity->fill($this->request->data());
 * ```
 *
 * @param array $data Key/value pairs from untrusted input.
 * @return $this
 */
    public function fill(array $data): static {
        return $this->set($data, ['guard' => true]);
    }

/**
 * Check or update which properties are fillable via {@see fill()}.
 *
 * The special key '*' allows all properties when set to true.
 *
 * ```php
 * $entity->fillable('title');              // true/false — is it fillable?
 * $entity->fillable('title', true);        // mark as fillable
 * $entity->fillable(['a', 'b'], true);     // mark several at once
 * $entity->fillable('*', true);            // allow everything (no restriction)
 * ```
 *
 * @param string|array $property Property name(s) to check or update.
 * @param bool|null $set True to allow, false to deny, null to read.
 * @return $this|bool
 */
    public function fillable($property, $set = null) {
        if ($set === null) {
            $value = $this->_fillable[$property] ?? null;
            return ($value === null && !empty($this->_fillable['*'])) || $value;
        }

        if ($property === '*') {
            $this->_fillable = array_map(function ($p) use ($set) {
                return (bool)$set;
            }, $this->_fillable);
            $this->_fillable['*'] = (bool)$set;
            return $this;
        }

        foreach ((array)$property as $prop) {
            $this->_fillable[$prop] = (bool)$set;
        }

        return $this;
    }

/**
 * @deprecated Use {@see fillable()} instead.
 */
    public function accessible($property, $set = null) {
        return $set === null ? $this->fillable($property) : $this->fillable($property, $set);
    }

/**
 * Returns the alias of the repository from which this entity came from.
 *
 * If called with no arguments, it returns the alias of the repository
 * this entity came from if it is known.
 *
 * @param string $alias the alias of the repository
 * @return string
 */
    public function source($alias = null) {
        if ($alias === null) {
            return $this->_registryAlias;
        }
        $this->_registryAlias = $alias;
        return $this;
    }

/**
 * Returns whether or not this entity is transient.
 * Transient entities are used as placeholders and are never 'dirty' or persisted.
 *
 * @return bool Whether or not the entity is virtual.
 */
    public function isTransient() {
        return $this->_isTransient;
    }

/**
 * For BC.
 * Returns whether or not this entity is transient.
 *
 * @deprecated Use isTransient() instead
 * @return bool Whether or not the entity is virtual.
 */
    public function isVirtual() {
        return $this->isTransient();
    }

/**
 * Returns a string representation of this object in a human readable format.
 *
 * @return string
 */
    public function __toString() {
        return json_encode($this, JSON_PRETTY_PRINT);
    }

/**
 * Sets the error messages for a field or a list of fields. When called
 * without the second argument it returns the validation
 * errors for the specified fields. If called with no arguments it returns
 * all the validation error messages stored in this entity and any other nested
 * entity.
 *
 * ### Example
 *
 * ```
 * // Sets the error messages for a single field
 * $entity->errors('salary', ['must be numeric', 'must be a positive number']);
 *
 * // Returns the error messages for a single field
 * $entity->errors('salary');
 *
 * // Returns all error messages indexed by field name
 * $entity->errors();
 *
 * // Sets the error messages for multiple fields at once
 * $entity->errors(['salary' => ['message'], 'name' => ['another message']);
 * ```
 *
 * When used as a setter, this method will return this entity instance for method
 * chaining.
 *
 * @param string|array|null $field The field to get errors for, or the array of errors to set.
 * @param string|array|null $errors The errors to be set for $field
 * @param bool $overwrite Whether or not to overwrite pre-existing errors for $field
 * @return array|$this
 */
    public function errors($field = null, $errors = null, $overwrite = false) {
        if ($field === null) {
            $diff = array_diff_key($this->_properties, $this->_errors);
            return $this->_errors + (new Collection($diff))
                ->filter(function ($value) {
                    return is_array($value) || $value instanceof Entity;
                })
                ->map(function ($value) {
                    return $this->_readError($value);
                })
                ->filter()
                ->toArray();
        }

        if (is_string($field) && $errors === null) {
            $errors = $this->_errors[$field] ?? [];
            if ($errors) {
                return $errors;
            }
            return $this->_nestedErrors($field);
        }

        if (!is_array($field)) {
            $field = [$field => $errors];
        }

        foreach ($field as $f => $error) {
            $this->_errors += [$f => []];
            $this->_errors[$f] = $overwrite ?
                (array)$error :
                array_merge($this->_errors[$f], (array)$error);
        }

        return $this;
    }

/**
 * Auxiliary method for getting errors in nested entities
 *
 * @param string $field the field in this entity to check for errors
 * @return array errors in nested entity if any
 */
    public function hasErrors($includeNested = true) {
        return !empty($this->_errors);
    }

/**
 * Auxiliary method for getting errors in nested entities
 *
 * @param string $field the field in this entity to check for errors
 * @return array errors in nested entity if any
 */
    protected function _nestedErrors($field) {
        $path = explode('.', $field);

        // Only one path element, check for nested entity with error.
        if (count($path) === 1) {
            return $this->_readError($this->get($path[0]));
        }

        $entity = $this;
        $len = count($path);

        while ($len) {
            $part = array_shift($path);
            $len = count($path);

            if ($entity instanceof Entity) {
                $val = $entity->get($part);
            } elseif (is_array($entity)) {
                $val = $entity[$part] ?? false;
            }

            if (is_array($val) ||
                $val instanceof Traversable ||
                $val instanceof Entity
            ) {
                $entity = $val;
            } else {
                $path[] = $part;
                break;
            }

        }

        if (count($path) <= 1) {
            return $this->_readError($entity, array_pop($path));
        }

        return [];
    }

/**
 * Read the error(s) from one or many objects.
 *
 * @param array|\Cake\Datasource\EntityTrait $object The object to read errors from.
 * @param string|null $path The field name for errors.
 * @return array
 */
    protected function _readError($object, $path = null) {
        if ($object instanceof Entity) {
            return $object->errors($path);
        }

        if (is_array($object)) {
            $array = array_map(function ($val) {
                if ($val instanceof Entity) {
                    return $val->errors();
                }
            }, $object);
            return array_filter($array);
        }

        return [];
    }

/**
 * Sets a field as invalid and not patchable into the entity.
 *
 * This is useful for batch operations when one needs to get the original value for an error message after patching.
 * This value could not be patched into the entity and is simply copied into the _invalid property for debugging purposes
 * or to be able to log it away.
 *
 * @param string|array|null $field The field to get invalid value for, or the value to set.
 * @param mixed|null $value The invalid value to be set for $field.
 * @param bool $overwrite Whether or not to overwrite pre-existing values for $field.
 * @return $this|mixed
 */
    public function invalid($field = null, $value = null, $overwrite = false) {
        if ($field === null) {
            return $this->_invalid;
        }

        if (is_string($field) && $value === null) {
            $value = $this->_invalid[$field] ?? null;
            return $value;
        }

        if (!is_array($field)) {
            $field = [$field => $value];
        }

        foreach ($field as $f => $value) {
            if ($overwrite) {
                $this->_invalid[$f] = $value;
                continue;
            }

            $this->_invalid += [$f => $value];
        }

        return $this;
    }

/**
 * Returns an array that can be used to describe the internal state of this
 * object.
 *
 * @return array
 */
    public function __debugInfo() {
        return [
            'new' => $this->isNew(),
            'wasNew' => $this->wasNew(),
            'isTransient' => $this->isTransient(),
            'fillable' => array_filter($this->_fillable),
            'properties' => $this->_properties,
            'dirty' => $this->_dirty,
            'cleaned' => $this->_cleaned,
            'original' => $this->_original,
            'propertiesList' => $this->_propertiesList,
            'originalList' => $this->_originalList,
            'virtual' => $this->_virtual,
            'errors' => $this->_errors,
            'repository' => $this->_registryAlias
        ];
    }

}
