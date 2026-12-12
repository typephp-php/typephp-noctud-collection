# Noctud Collection TypePHP Extension

Enables TypePHP runtime type checking and reified generic enforcement for [noctud/collection](https://github.com/noctud/collection).

[![Latest Version](https://img.shields.io/packagist/v/typephp/typephp-noctud-collection.svg?style=flat&color=blue)](https://packagist.org/packages/typephp/typephp-noctud-collection)
[![License](https://img.shields.io/packagist/l/typephp/typephp-noctud-collection.svg?style=flat)](https://github.com/typephp/typephp-noctud-collection/blob/main/LICENSE.md)

---

## Overview

[noctud/collection](https://github.com/noctud/collection) provides Kotlin-inspired, key-preserving mutable and immutable `List`, `Set`, `Map`, and lazy `Sequence` structures with PHPStan Level 9 generics. However, PHP erases `@template` annotations at runtime, so mutable collections, map keys and values, array shapes, and scalar refinements remain unchecked outside static analysis.

This extension bridges **TypePHP** and **noctud/collection**. It selectively whitelists all generic interfaces, `*Logic` traits, concrete collections, live views, and factory functions while leaving internal stores, operations, and exceptions uninstrumented for minimal overhead.

---

## Native Noctud Collection vs. With TypePHP Extension

| Feature | Native `noctud/collection` | With TypePHP Extension |
| :--- | :--- | :--- |
| **Element Type Enforcement (`List<E>`, `Set<E>`)** | Static analysis only | Enforced at runtime on `add()`, `set()`, `offsetSet()`, factories, and more |
| **Map Key & Value Enforcement (`Map<K, V>`)** | Runtime key checks only on `IntMap` and `StringMap` | Enforces arbitrary `K` and `V` (classes, `Hashable` keys, scalar refinements, unions) |
| **Scalar Refinements** | Static analysis only | Enforced (`positive-int`, `non-empty-string`, `int<1, 100>`, etc.) |
| **Array Shapes & Unions** | Static analysis only | Enforced (`MutableList<array{id: positive-int, name: non-empty-string}>`, `MutableList<Dog\|Cat>`) |
| **Transformations & Type Narrowing** | Static analysis only | Reified across `filter()`, `filterNotNull()`, `filterInstanceOf()`, `map()`, `flatMap()`, `groupBy()`, and `flip()` |
| **Self-Preserving Domain Collections** | Static analysis only | Enforced on `SelfPreservingImmutable{List,Set,Map}Logic` |
| **Tracked Views & Live Map Views** | Static analysis only | Enforced across `tracked()`, `$map->keys`, `$map->values`, and `$map->entries` |
| **Lazy Collections & Sequences** | Static analysis only | Enforced across closure-backed lazy proxies, `sequenceOf()`, `generateSequence()`, and terminals |
| **Runtime Generic Introspection** | Unsupported | Supported via `TypePHP::getGenericType($collection)` |

---

## Installation

### Development & Testing (Recommended)

This library is primarily intended as a development dependency for local development, test suites (Pest, PHPUnit), and CI/CD pipelines:

```bash
composer require --dev typephp/typephp-noctud-collection
```

### Production Runtime (Optional)

If your application requires strict runtime generic enforcement in production, install it as a standard dependency:

```bash
composer require typephp/typephp-noctud-collection
```

*Note: In production environments, enable OPcache and JIT, and run `php bin/typephp cache:warm` during deployment.*

---

## Configuration

Register `NoctudCollectionExtension` in your project's `typephp.php`:

```php
// typephp.php
use TypePHP\NoctudCollection\Extension\NoctudCollectionExtension;

return [
    'enabled' => true,

    'extensions' => [
        NoctudCollectionExtension::class,
    ],

    'include' => [
        'src/**',
        'app/**',
    ],

    'exclude' => [
        'vendor/**',
    ],
];
```

---

## Usage Examples

### 1. Mutable Lists & Factory Functions

```php
use Noctud\Collection\List\MutableList;
use App\Domain\Dog;
use App\Domain\Car;
use function Noctud\Collection\mutableListOf;

/** @var MutableList<Dog> $dogs */
$dogs = mutableListOf();

$dogs->add(new Dog('Rex'));  // Valid
$dogs[] = new Dog('Buddy');  // Valid (ArrayAccess supported)

$dogs->add(new Car());       // Throws TypePHP\Exception\TypeError
```

### 2. Immutable Lists & Invariant Assignment

```php
use Noctud\Collection\List\ImmutableList;
use function Noctud\Collection\listOf;

/** @var ImmutableList<int> $list */
$list = listOf(['a', 'b', 'c']); // Throws TypePHP\Exception\TypeError
```

### 3. Refined Scalars & Array Shapes

```php
use Noctud\Collection\List\MutableList;
use function Noctud\Collection\mutableListOf;

/** @var MutableList<array{id: positive-int, name: non-empty-string}> $users */
$users = mutableListOf();

$users->add(['id' => 1, 'name' => 'Alice']);  // Valid
$users->add(['id' => -1, 'name' => 'Alice']); // Throws TypeError
```

### 4. Key-Preserving Maps & Object Keys

```php
use Noctud\Collection\Map\MutableMap;
use App\Domain\Dog;
use App\Domain\DogId;
use App\Domain\Car;
use function Noctud\Collection\mutableMapOf;

/** @var MutableMap<DogId, Dog> $map */
$map = mutableMapOf();

$map->put(new DogId(1), new Dog('Rex')); // Valid
$map->put('invalid', new Dog('Nope'));   // Throws TypeError (key must be DogId)
$map->put(new DogId(2), new Car());      // Throws TypeError (value must be Dog)
```

### 5. Self-Preserving Domain Collections

```php
use Noctud\Collection\List\ArrayList\ArrayIndexStore;
use Noctud\Collection\List\ImmutableList;
use Noctud\Collection\List\SelfPreservingImmutableListLogic;
use App\Domain\Dog;
use App\Domain\Car;

/**
 * @implements ImmutableList<Dog>
 */
class DogImmutableList implements ImmutableList
{
    /** @use SelfPreservingImmutableListLogic<Dog> */
    use SelfPreservingImmutableListLogic;

    /** @param iterable<Dog> $data */
    public function __construct(iterable $data = [])
    {
        $this->store = new ArrayIndexStore($data);
    }
}

$dogs = new DogImmutableList([new Dog('Rex')]);
$dogs->add(new Car()); // Throws TypeError (self-preserving collections are strict)
```

### 6. Tracked Collections & Lazy Sequences

```php
use Noctud\Collection\List\MutableList;
use Noctud\Collection\Sequence\Sequence;
use App\Domain\Dog;
use App\Domain\Car;
use function Noctud\Collection\mutableListOf;
use function Noctud\Collection\sequenceOf;

/** @var MutableList<Dog> $list */
$list = mutableListOf();
$tracked = $list->tracked();
$tracked->add(new Car()); // Throws TypeError

/** @var Sequence<Dog> $seq */
$seq = sequenceOf([new Dog('Rex')]);
$seq->contains(new Car()); // Throws TypeError
```

### 7. Reified Transformations & Narrowing

```php
use Noctud\Collection\List\ImmutableList;
use App\Domain\Dog;
use TypePHP\TypePHP;
use function Noctud\Collection\listOf;

/** @var ImmutableList<Dog|null> $nullableDogs */
$nullableDogs = listOf([new Dog('Rex'), null, new Dog('Buddy')]);

$dogs = $nullableDogs->filterNotNull();
echo TypePHP::getGenericType($dogs); // App\Domain\Dog

$dogs->contains(null); // Throws TypeError
```

---

## Supported Noctud Collection Types

| Type | Generic Parameters | Included Implementations |
| :--- | :--- | :--- |
| `ListInterface`, `ImmutableList`, `MutableList`, `MutableTrackedList` | `E` | `ImmutableArrayList`, `MutableArrayList`, `MutableTrackedArrayList`, `*ListLogic`, `SelfPreservingImmutableListLogic` |
| `Set`, `ImmutableSet`, `MutableSet`, `MutableTrackedSet` | `E` | `ImmutableHashSet`, `MutableHashSet`, `MutableTrackedHashSet`, `*SetLogic`, `SelfPreservingImmutableSetLogic` |
| `Map`, `ImmutableMap`, `MutableMap`, `MutableTrackedMap` | `K`, `V` | `ImmutableHashMap`, `MutableHashMap`, `MutableTrackedHashMap`, `ImmutableIntMap`, `MutableIntMap`, `ImmutableStringMap`, `MutableStringMap`, `SimpleMapEntry`, `MapKeySet`, `MapValueCollection`, `MapEntrySet`, `*MapLogic`, `SelfPreservingImmutableMapLogic` |
| `Sequence` | `E` | `GeneratorSequence`, `SequenceLogic` |
| Factory Functions | `E`, `K`, `V` | `listOf`, `mutableListOf`, `setOf`, `mutableSetOf`, `mapOf`, `mapOfPairs`, `mutableMapOf`, `mutableMapOfPairs`, `stringMapOf`, `mutableStringMapOf`, `intMapOf`, `mutableIntMapOf`, `sequenceOf`, `generateSequence` |

---

## Testing

Run the test suite using Pest:

```bash
composer test
# or
./vendor/bin/pest
```

---

## License

This project is open-source software licensed under the [MIT License](LICENSE.md).
