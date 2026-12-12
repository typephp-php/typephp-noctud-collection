<?php

declare(strict_types=1);

use Noctud\Collection\Exception\ConversionException;
use Noctud\Collection\Exception\UnsupportedOperationException;
use Noctud\Collection\Map\HashMap\ImmutableHashMap;
use Noctud\Collection\Map\ImmutableMap;
use Noctud\Collection\Map\IntMap\MutableIntMap;
use Noctud\Collection\Map\KeyCollisionStrategy;
use Noctud\Collection\Map\MapEntry;
use Noctud\Collection\Map\MutableMap;
use Noctud\Collection\Map\SimpleMapEntry;
use Noctud\Collection\Map\StringMap\MutableStringMap;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Cat;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\intMapOf;
use function Noctud\Collection\mapOf;
use function Noctud\Collection\mutableMapOf;
use function Noctud\Collection\stringMapOf;

describe('Noctud Map Key Preservation, Full Mutations & Widening Surface', function () {
    test('preserves mixed scalar key types without PHP casting and handles KeyCollisionStrategy', function () {
        /** @var MutableMap<string|int|bool|float, Dog> $map */
        $map = mutableMapOf();

        $map->put('1', new Dog('StrOne'));
        $map->put(1, new Dog('IntOne'));
        $map->put(true, new Dog('BoolTrue'));
        $map->put(1.0, new Dog('FloatOne'));

        expect($map->count())->toBe(4)
            ->and($map->get('1')->name)->toBe('StrOne')
            ->and($map->get(1)->name)->toBe('IntOne')
            ->and($map->get(true)->name)->toBe('BoolTrue')
            ->and($map->get(1.0)->name)->toBe('FloatOne');

        $pairs = $map->toPairs();
        expect($pairs[0][0])->toBe('1')
            ->and($pairs[1][0])->toBe(1)
            ->and($pairs[2][0])->toBeTrue()
            ->and($pairs[3][0])->toBe(1.0);

        expect(fn () => $map->toArray(KeyCollisionStrategy::Throw))
            ->toThrow(ConversionException::class);

        $keepFirst = $map->toArray(KeyCollisionStrategy::KeepFirst);
        $keepLast = $map->toArray(KeyCollisionStrategy::KeepLast);

        expect($keepFirst[1]->name)->toBe('StrOne')
            ->and($keepLast[1]->name)->toBe('FloatOne');
    });

    test('distinguishes non-Hashable object keys by identity and enforces K on get*() accessors', function () {
        $dogA = new Dog('Rex');
        $dogB = new Dog('Rex');

        /** @var MutableMap<Dog, string> $owners */
        $owners = mutableMapOf();
        $owners->put($dogA, 'Alice');
        $owners->put($dogB, 'Bob');

        expect($owners->count())->toBe(2)
            ->and($owners->get($dogA))->toBe('Alice')
            ->and($owners->get($dogB))->toBe('Bob')
            ->and($owners->getOrNull(new Dog('Unknown')))->toBeNull()
            ->and($owners->getOrDefault(new Dog('Unknown'), 'None'))->toBe('None')
            ->and($owners->getOrCompute(new Dog('Unknown'), fn (): string => 'Computed'))->toBe('Computed');

        expect(fn () => $owners->get(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $owners->getOrNull(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $owners->getOrDefault(new Car(), 'None'))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $owners->getOrCompute(new Car(), fn (): string => 'X'))->toThrow(TypeError::class, Dog::class);
    });

    test('supports full Map querying, slicing, ordering, mapNotNull, flatMap, iteration, and $entries reification', function () {
        /** @var ImmutableMap<string, Dog> $map */
        $map = mapOf([
            'b' => new Dog('Bravo', 2),
            'a' => new Dog('Alpha', 5),
            'c' => new Dog('Charlie', 4),
        ]);

        expect($map->isEmpty())->toBeFalse()
            ->and($map->isNotEmpty())->toBeTrue()
            ->and($map->containsKey('a'))->toBeTrue()
            ->and($map->containsValue($map->get('a')))->toBeTrue()
            ->and($map->all(fn (Dog $d, string $k): bool => $d->age > 0))->toBeTrue()
            ->and($map->any(fn (Dog $d, string $k): bool => $k === 'a'))->toBeTrue()
            ->and($map->none(fn (Dog $d, string $k): bool => $d->age > 10))->toBeTrue()
            ->and($map->countWhere(fn (Dog $d, string $k): bool => $d->age >= 4))->toBe(2);

        $seenEntries = [];
        $seenKeys = [];
        $seenVals = [];
        $map->onEach(function (Dog $d, string $k) use (&$seenEntries): void {
            $seenEntries[] = "{$k}:{$d->name}";
        })->onEachKey(function (string $k) use (&$seenKeys): void {
            $seenKeys[] = $k;
        })->onEachValue(function (Dog $d) use (&$seenVals): void {
            $seenVals[] = $d->name;
        });

        expect($seenEntries)->toBe(['b:Bravo', 'a:Alpha', 'c:Charlie'])
            ->and($seenKeys)->toBe(['b', 'a', 'c'])
            ->and($seenVals)->toBe(['Bravo', 'Alpha', 'Charlie']);

        $forEachCount = 0;
        $map->forEach(function (Dog $d, string $k) use (&$forEachCount): void {
            $forEachCount++;
        });
        $map->forEachKey(function (string $k) use (&$forEachCount): void {
            $forEachCount++;
        });
        $map->forEachValue(function (Dog $d) use (&$forEachCount): void {
            $forEachCount++;
        });
        expect($forEachCount)->toBe(9);

        $seniorLabels = $map->mapNotNull(fn (Dog $d, string $k): ?string => $d->age >= 4 ? "{$k}:{$d->name}" : null);
        expect($seniorLabels->toArray())->toBe(['a:Alpha', 'c:Charlie'])
            ->and(TypePHP::getGenericType($seniorLabels))->toBe('string');

        /** @var Closure(Dog, string): list<string> $expand */
        $expand = fn (Dog $d, string $k): array => [$k, $d->name];
        $expanded = $map->flatMap($expand);
        expect($expanded->toArray())->toBe(['b', 'Bravo', 'a', 'Alpha', 'c', 'Charlie'])
            ->and(TypePHP::getGenericType($expanded))->toBe('string');

        $ordered = [
            $map->sortedByKeyDesc(),
            $map->sortedByValueDesc(fn (Dog $d): int => $d->age),
            $map->sortedBy(fn (Dog $d, string $k): int => $d->age),
            $map->sortedByDesc(fn (Dog $d, string $k): int => $d->age),
            $map->sortedWithKey(fn (string $k1, string $k2): int => $k1 <=> $k2),
            $map->sortedWithValue(fn (Dog $d1, Dog $d2): int => $d1->age <=> $d2->age),
            $map->shuffled(),
            $map->takeLast(2),
            $map->dropLast(1),
            $map->takeWhile(fn (Dog $d, string $k): bool => $d->age < 5),
            $map->dropWhile(fn (Dog $d, string $k): bool => $d->age < 5),
            $map->takeLastWhile(fn (Dog $d, string $k): bool => $d->age >= 4),
            $map->dropLastWhile(fn (Dog $d, string $k): bool => $d->age >= 4),
        ];

        foreach ($ordered as $derived) {
            expect(TypePHP::getGenericType($derived, 'K'))->toBe('string')
                ->and(TypePHP::getGenericType($derived, 'V'))->toBe(Dog::class);
        }

        // $map->entries (MapEntrySet<K, V>) reification
        $entries = $map->entries;
        $firstEntry = $entries->first();
        expect($firstEntry)->toBeInstanceOf(MapEntry::class)
            ->and($firstEntry->key)->toBe('b')
            ->and($firstEntry->value->name)->toBe('Bravo')
            ->and($entries->contains($firstEntry))->toBeTrue();

        expect(fn () => $entries->contains(new Car()))->toThrow(TypeError::class);
        expect(fn () => $entries->contains(new SimpleMapEntry(123, new Dog('Bad'))))->toThrow(TypeError::class);
    });

    test('supports full ImmutableMap and MutableMap mutations, ArrayAccess immutability, copy isolation, and jsonSerialize', function () {
        /** @var ImmutableMap<string, Dog|null> $imm */
        $imm = mapOf(['a' => new Dog('Alpha', 1), 'b' => null, 'c' => new Dog('Charlie', 5)]);

        $widened = $imm->put('cat', new Cat('Mittens'));
        $sameIfPresent = $imm->putIfAbsent('a', new Cat('Ignored'));
        $putFirst = $imm->putFirst('z', new Dog('First', 3));
        $putAll = $imm->putAll(['d' => new Dog('Delta', 4)]);
        $putAllPairs = $imm->putAllPairs([['e', new Dog('Echo', 2)]]);
        $removed = $imm->remove('b');
        $removedFirst = $imm->removeFirst();
        $removedLast = $imm->removeLast();
        $removedIf = $imm->removeIf(fn (?Dog $d, string $k): bool => $k === 'a');
        $removedIfKey = $imm->removeIfKey(fn (string $k): bool => $k === 'c');
        $removedIfVal = $imm->removeIfValue(fn (?Dog $d): bool => $d === null);
        $removedNulls = $imm->removeNullValues();

        expect($widened->count())->toBe(4)
            ->and($sameIfPresent)->toBe($imm)
            ->and($putFirst->keys->first())->toBe('z')
            ->and($putAll->count())->toBe(4)
            ->and($putAllPairs->count())->toBe(4)
            ->and($removed->count())->toBe(2)
            ->and($removedFirst->keys->toArray())->toBe(['b', 'c'])
            ->and($removedLast->keys->toArray())->toBe(['a', 'b'])
            ->and($removedIf->count())->toBe(2)
            ->and($removedIfKey->count())->toBe(2)
            ->and($removedIfVal->count())->toBe(2)
            ->and($removedNulls->count())->toBe(2);

        expect(fn () => $imm['x'] = new Dog('No'))->toThrow(UnsupportedOperationException::class);
        expect(function () use ($imm) {
            unset($imm['a']);
        })->toThrow(UnsupportedOperationException::class);

        // MutableMap full mutations + ordering + copy isolation
        /** @var MutableMap<string, Dog> $mut */
        $mut = mutableMapOf([
            'c' => new Dog('Charlie', 3),
            'a' => new Dog('Alpha', 1),
            'b' => new Dog('Bravo', 2),
        ]);

        $copy = $mut->toMutable();
        $copy->put('d', new Dog('Delta', 4));
        expect($mut->count())->toBe(3)
            ->and($copy->count())->toBe(4)
            ->and(TypePHP::getGenericType($copy, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($copy, 'V'))->toBe(Dog::class);

        $mut->sortByKey();
        expect($mut->keys->toArray())->toBe(['a', 'b', 'c']);
        $mut->sortByKeyDesc();
        expect($mut->keys->toArray())->toBe(['c', 'b', 'a']);
        $mut->sortByValue(fn (Dog $d): int => $d->age);
        expect($mut->keys->toArray())->toBe(['a', 'b', 'c']);
        $mut->sortByValueDesc(fn (Dog $d): int => $d->age);
        expect($mut->keys->toArray())->toBe(['c', 'b', 'a']);
        $mut->sortBy(fn (Dog $d, string $k): int => $d->age);
        expect($mut->keys->toArray())->toBe(['a', 'b', 'c']);
        $mut->sortByDesc(fn (Dog $d, string $k): int => $d->age);
        expect($mut->keys->toArray())->toBe(['c', 'b', 'a']);
        $mut->sortWithKey(fn (string $k1, string $k2): int => $k1 <=> $k2);
        expect($mut->keys->toArray())->toBe(['a', 'b', 'c']);
        $mut->sortWithValue(fn (Dog $d1, Dog $d2): int => $d2->age <=> $d1->age);
        expect($mut->keys->toArray())->toBe(['c', 'b', 'a']);
        $mut->sortWith(fn (MapEntry $e1, MapEntry $e2): int => $e1->value->age <=> $e2->value->age);
        expect($mut->keys->toArray())->toBe(['a', 'b', 'c']);
        $mut->reverse();
        expect($mut->keys->toArray())->toBe(['c', 'b', 'a']);
        $mut->shuffle();
        expect($mut->count())->toBe(3);

        unset($mut['b']);
        $mut->remove('c');
        $mut->removeIfKey(fn (string $k): bool => $k === 'nonexistent');
        $mut->removeIf(fn (Dog $d, string $k): bool => $d->age > 10);
        $mut->removeFirst();
        $mut->removeLast();
        $mut->clear();
        expect($mut->isEmpty())->toBeTrue();

        /** @var ImmutableMap<string, int> $jsonMap */
        $jsonMap = mapOf(['a' => 1, 'b' => 2]);
        expect(json_encode($jsonMap))->toBe('{"a":1,"b":2}');
    });

    test('ImmutableIntMap and ImmutableStringMap widen across putIfAbsent, putFirst, putAll(Generator), putAllPairs, mapKeys, flip, and toMutable()', function () {
        /** @var ImmutableMap<int, Dog> $intMap */
        $intMap = intMapOf([1 => new Dog('Rex', 5)]);

        $genAssoc = (static function (): Generator {
            yield 2 => new Dog('Buddy', 3);
            yield 'str' => new Cat('Mittens');
        })();
        $genPairs = (static function (): Generator {
            yield ['str', new Cat('Mittens')];
        })();

        expect($intMap->putIfAbsent(1, new Cat('Ignored')))->toBe($intMap)
            ->and($intMap->putIfAbsent('k', new Cat('Added')))->toBeInstanceOf(ImmutableHashMap::class)
            ->and($intMap->putFirst('first', new Cat('First')))->toBeInstanceOf(ImmutableHashMap::class)
            ->and($intMap->putAll($genAssoc))->toBeInstanceOf(ImmutableHashMap::class)
            ->and($intMap->putAllPairs($genPairs))->toBeInstanceOf(ImmutableHashMap::class);

        $intMapKeys = $intMap->mapKeys(fn (Dog $d, int $k): string => "id_{$k}");
        expect($intMapKeys)->toBeInstanceOf(ImmutableHashMap::class)
            ->and(TypePHP::getGenericType($intMapKeys, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($intMapKeys, 'V'))->toBe(Dog::class);

        $intToMutable = $intMap->toMutable();
        expect($intToMutable)->toBeInstanceOf(MutableIntMap::class);
        expect(fn () => $intToMutable->put(2, new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $intToMutable->put('bad', new Dog('No')))->toThrow(TypeError::class);

        /** @var ImmutableMap<string, Dog> $strMap */
        $strMap = stringMapOf(['a' => new Dog('Rex', 5)]);

        $strGenAssoc = (static function (): Generator {
            yield 'b' => new Dog('Buddy', 3);
            yield 99 => new Cat('Mittens');
        })();
        $strGenPairs = (static function (): Generator {
            yield [99, new Cat('Mittens')];
        })();

        expect($strMap->putIfAbsent('a', new Cat('Ignored')))->toBe($strMap)
            ->and($strMap->putIfAbsent(99, new Cat('Added')))->toBeInstanceOf(ImmutableHashMap::class)
            ->and($strMap->putFirst(99, new Cat('First')))->toBeInstanceOf(ImmutableHashMap::class)
            ->and($strMap->putAll($strGenAssoc))->toBeInstanceOf(ImmutableHashMap::class)
            ->and($strMap->putAllPairs($strGenPairs))->toBeInstanceOf(ImmutableHashMap::class);

        $strToMutable = $strMap->toMutable();
        expect($strToMutable)->toBeInstanceOf(MutableStringMap::class);
        expect(fn () => $strToMutable->put('b', new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $strToMutable->put(123, new Dog('No')))->toThrow(TypeError::class);

        /** @var ImmutableMap<int, string> $flippable */
        $flippable = intMapOf([1 => 'one', 2 => 'two']);
        $flipped = $flippable->flip();
        expect($flipped)->toBeInstanceOf(ImmutableHashMap::class)
            ->and($flipped->get('one'))->toBe(1)
            ->and(TypePHP::getGenericType($flipped, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($flipped, 'V'))->toBe('int');
    });
});
