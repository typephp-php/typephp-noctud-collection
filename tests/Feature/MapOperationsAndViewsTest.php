<?php

declare(strict_types=1);

use Noctud\Collection\Map\HashMap\ImmutableHashMap;
use Noctud\Collection\Map\ImmutableMap;
use Noctud\Collection\Map\KeyCollisionStrategy;
use Noctud\Collection\Map\MapEntry;
use Noctud\Collection\Map\MutableMap;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Cat;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\intMapOf;
use function Noctud\Collection\mapOf;
use function Noctud\Collection\mutableMapOf;
use function Noctud\Collection\stringMapOf;

describe('Noctud Map Operations, Widening Fallback & Live Views Reification', function () {
    test('preserves and re-infers K and V across filter*, mapKeys, mapValues, mapValuesNotNull, flip, and map()', function () {
        /** @var ImmutableMap<string, Dog> $map */
        $map = mapOf([
            'b' => new Dog('Bravo', 2),
            'a' => new Dog('Alpha', 5),
            'c' => new Dog('Charlie', 4),
        ]);

        $filteredKeys = $map->filterKeys(fn (string $k): bool => $k !== 'b');
        $filteredVals = $map->filterValues(fn (Dog $d): bool => $d->age >= 4);

        expect($filteredKeys->count())->toBe(2)
            ->and($filteredVals->count())->toBe(2)
            ->and(TypePHP::getGenericType($filteredKeys, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($filteredKeys, 'V'))->toBe(Dog::class)
            ->and(TypePHP::getGenericType($filteredVals, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($filteredVals, 'V'))->toBe(Dog::class);

        $byAgeKey = $map->mapKeys(fn (Dog $d, string $k): int => $d->age);
        expect($byAgeKey->get(5)->name)->toBe('Alpha')
            ->and(TypePHP::getGenericType($byAgeKey, 'K'))->toBe('int')
            ->and(TypePHP::getGenericType($byAgeKey, 'V'))->toBe(Dog::class);

        $ages = $map->mapValues(fn (Dog $d, string $k): int => $d->age);
        expect($ages->get('a'))->toBe(5)
            ->and(TypePHP::getGenericType($ages, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($ages, 'V'))->toBe('int');

        $seniorAges = $map->mapValuesNotNull(fn (Dog $d): ?int => $d->age >= 4 ? $d->age : null);
        expect($seniorAges->toArray())->toBe(['a' => 5, 'c' => 4])
            ->and(TypePHP::getGenericType($seniorAges, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($seniorAges, 'V'))->toBe('int');

        $flipped = $ages->flip(KeyCollisionStrategy::Throw);
        expect($flipped->get(5))->toBe('a')
            ->and(TypePHP::getGenericType($flipped, 'K'))->toBe('int')
            ->and(TypePHP::getGenericType($flipped, 'V'))->toBe('string');

        $labels = $map->map(fn (Dog $d, string $k): string => "{$k}:{$d->name}");
        expect($labels->toArray())->toBe(['b:Bravo', 'a:Alpha', 'c:Charlie'])
            ->and(TypePHP::getGenericType($labels))->toBe('string');
    });

    test('narrows values with filterValuesNotNull() and filterValuesInstanceOf()', function () {
        /** @var ImmutableMap<string, Dog|null> $nullable */
        $nullable = mapOf(['a' => new Dog('Rex'), 'b' => null]);

        $clean = $nullable->filterValuesNotNull();
        expect($clean->count())->toBe(1)
            ->and(TypePHP::getGenericType($clean, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($clean, 'V'))->toBe(Dog::class);

        /** @var ImmutableMap<string, Dog|Cat> $pets */
        $pets = mapOf(['d' => new Dog('Rex'), 'c' => new Cat('Mittens')]);

        $onlyDogs = $pets->filterValuesInstanceOf(Dog::class);
        expect($onlyDogs->count())->toBe(1)
            ->and(TypePHP::getGenericType($onlyDogs, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($onlyDogs, 'V'))->toBe(Dog::class);
    });

    test('preserves K and V across map sorting, slicing, and mutable removeIf* operations', function () {
        /** @var ImmutableMap<string, Dog> $map */
        $map = mapOf([
            'c' => new Dog('Charlie', 3),
            'a' => new Dog('Alpha', 1),
            'b' => new Dog('Bravo', 2),
        ]);

        $byKey = $map->sortedByKey();
        $byVal = $map->sortedByValue(fn (Dog $d): int => $d->age);
        $byEntry = $map->sortedWith(fn (MapEntry $e1, MapEntry $e2): int => $e1->value->age <=> $e2->value->age);
        $taken = $byKey->takeFirst(2);
        $dropped = $byKey->dropFirst(1);
        $reversed = $byKey->reversed();

        expect($byKey->keys->toArray())->toBe(['a', 'b', 'c'])
            ->and($byVal->keys->toArray())->toBe(['a', 'b', 'c'])
            ->and($byEntry->keys->toArray())->toBe(['a', 'b', 'c'])
            ->and($taken->keys->toArray())->toBe(['a', 'b'])
            ->and($dropped->keys->toArray())->toBe(['b', 'c'])
            ->and($reversed->keys->toArray())->toBe(['c', 'b', 'a']);

        foreach ([$byKey, $byVal, $byEntry, $taken, $dropped, $reversed] as $derived) {
            expect(TypePHP::getGenericType($derived, 'K'))->toBe('string')
                ->and(TypePHP::getGenericType($derived, 'V'))->toBe(Dog::class);
        }

        /** @var MutableMap<string, Dog|null> $mutable */
        $mutable = mutableMapOf([
            'a' => new Dog('Rex', 5),
            'b' => null,
            'c' => new Dog('Pup', 1),
        ]);

        $mutable->removeNullValues();
        $mutable->removeIfValue(fn (?Dog $d): bool => $d !== null && $d->age < 3);
        expect($mutable->keys->toArray())->toBe(['a']);

        expect(fn () => $mutable->getOrPut('bad', fn (): Car => new Car()))
            ->toThrow(TypeError::class);
    });

    test('ImmutableIntMap and ImmutableStringMap widen cleanly to ImmutableHashMap on foreign keys', function () {
        /** @var ImmutableMap<int, Dog> $intMap */
        $intMap = intMapOf([1 => new Dog('Rex')]);
        $widenedFromInt = $intMap->put('two', new Cat('Mittens'));

        expect($widenedFromInt)->toBeInstanceOf(ImmutableHashMap::class)
            ->and($widenedFromInt->count())->toBe(2);

        /** @var ImmutableMap<string, Dog> $strMap */
        $strMap = stringMapOf(['one' => new Dog('Rex')]);
        $widenedFromStr = $strMap->put(2, new Cat('Mittens'));

        expect($widenedFromStr)->toBeInstanceOf(ImmutableHashMap::class)
            ->and($widenedFromStr->count())->toBe(2);

        expect(function () use ($widenedFromInt) {
            /** @var ImmutableMap<int, Dog> $strict */
            $strict = $widenedFromInt;

            return $strict;
        })->toThrow(TypeError::class);
    });

    test('live views ($keys, $values, $entries) stay synchronized and enforce reified generics', function () {
        /** @var MutableMap<string, Dog> $map */
        $map = mutableMapOf(['a' => new Dog('Rex')]);

        $keys = $map->keys;
        $values = $map->values;
        $entries = $map->entries;

        $map->put('b', new Dog('Buddy'));

        expect($keys->toArray())->toBe(['a', 'b'])
            ->and($values->count())->toBe(2)
            ->and($entries->count())->toBe(2)
            ->and(TypePHP::getGenericType($keys))->toBe('string')
            ->and(TypePHP::getGenericType($values))->toBe(Dog::class);

        expect(fn () => $keys->contains(123))->toThrow(TypeError::class, 'string');
        expect(fn () => $values->contains(new Car()))->toThrow(TypeError::class, Dog::class);
    });
});
