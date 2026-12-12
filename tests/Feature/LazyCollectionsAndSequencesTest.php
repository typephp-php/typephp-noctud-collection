<?php

declare(strict_types=1);

use Noctud\Collection\Exception\NonReplayableSourceException;
use Noctud\Collection\List\ImmutableList;
use Noctud\Collection\List\MutableList;
use Noctud\Collection\Map\ImmutableMap;
use Noctud\Collection\Map\MutableMap;
use Noctud\Collection\Sequence\Sequence;
use Noctud\Collection\Set\MutableSet;
use Tests\Fixtures\Collections\DogImmutableList;
use Tests\Fixtures\Collections\DogImmutableMap;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\intMapOf;
use function Noctud\Collection\listOf;
use function Noctud\Collection\mapOf;
use function Noctud\Collection\mutableListOf;
use function Noctud\Collection\mutableMapOf;
use function Noctud\Collection\mutableSetOf;
use function Noctud\Collection\sequenceOf;
use function Noctud\Collection\stringMapOf;

describe('Lazy Proxy Collections, Full Sequence Pipelines & Self-Preserving Escape Hatches', function () {
    test('closure-backed lazy collections defer initialization and enforce reified generics', function () {
        $listInitialized = false;
        /** @var MutableList<Dog> $lazyList */
        $lazyList = mutableListOf(function () use (&$listInitialized): array {
            $listInitialized = true;

            return [new Dog('LazyRex')];
        });

        expect($listInitialized)->toBeFalse()
            ->and(TypePHP::getGenericType($lazyList))->toBe(Dog::class);

        expect($lazyList->first()->name)->toBe('LazyRex')
            ->and($listInitialized)->toBeTrue();

        expect(fn () => $lazyList->add(new Car()))->toThrow(TypeError::class, Dog::class);

        $setInitialized = false;
        /** @var MutableSet<Dog> $lazySet */
        $lazySet = mutableSetOf(function () use (&$setInitialized): array {
            $setInitialized = true;

            return [new Dog('LazySetDog')];
        });
        expect($setInitialized)->toBeFalse();
        expect($lazySet->count())->toBe(1)
            ->and($setInitialized)->toBeTrue();
        expect(fn () => $lazySet->add(new Car()))->toThrow(TypeError::class, Dog::class);

        $mapInitialized = false;
        /** @var MutableMap<string, Dog> $lazyMap */
        $lazyMap = mutableMapOf(function () use (&$mapInitialized): array {
            $mapInitialized = true;

            return ['a' => new Dog('LazyMapDog')];
        });
        expect($mapInitialized)->toBeFalse();
        expect($lazyMap->get('a')->name)->toBe('LazyMapDog')
            ->and($mapInitialized)->toBeTrue();
        expect(fn () => $lazyMap->put('b', new Car()))->toThrow(TypeError::class, Dog::class);

        /** @var ImmutableMap<int, Dog> $lazyIntMap */
        $lazyIntMap = intMapOf(fn (): array => [1 => new Dog('IntDog')]);
        /** @var ImmutableMap<string, Dog> $lazyStrMap */
        $lazyStrMap = stringMapOf(fn (): array => ['k' => new Dog('StrDog')]);
        /** @var ImmutableList<Dog> $lazyImmList */
        $lazyImmList = listOf(fn (): array => [new Dog('ImmDog')]);
        /** @var ImmutableMap<string, Dog> $lazyImmMap */
        $lazyImmMap = mapOf(fn (): array => ['k' => new Dog('ImmMapDog')]);

        expect($lazyIntMap->get(1)->name)->toBe('IntDog')
            ->and($lazyStrMap->get('k')->name)->toBe('StrDog')
            ->and($lazyImmList->first()->name)->toBe('ImmDog')
            ->and($lazyImmMap->get('k')->name)->toBe('ImmMapDog');
    });

    test('asSequence() creates a live lazy Sequence<E> preserving reified generics', function () {
        /** @var MutableList<Dog> $dogs */
        $dogs = mutableListOf([new Dog('Rex', 5)]);

        $seq = $dogs->asSequence();
        expect(TypePHP::getGenericType($seq))->toBe(Dog::class);

        // Live view reflects subsequent mutations on every pass
        $dogs->add(new Dog('Buddy', 4));

        $names = $seq->map(fn (Dog $d): string => $d->name)->toList();
        expect($names->toArray())->toBe(['Rex', 'Buddy'])
            ->and(TypePHP::getGenericType($names))->toBe('string');

        expect(fn () => $seq->contains(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $seq->containsAll([new Car()]))->toThrow(TypeError::class, Dog::class);
    });

    test('Sequence preserves reification across chunked, windowed, zip, groupBy, countBy, partition, and constrainOnce', function () {
        /** @var Sequence<Dog> $seq */
        $seq = sequenceOf([
            new Dog('Rex', 5),
            new Dog('Pup', 1),
            new Dog('Buddy', 5),
        ]);

        $filtered = $seq->filter(fn (Dog $d): bool => $d->age >= 1);
        $mapped = $filtered->map(fn (Dog $d): string => $d->name);
        $distinctAges = $seq->distinctBy(fn (Dog $d): int => $d->age);

        expect(TypePHP::getGenericType($filtered))->toBe(Dog::class)
            ->and(TypePHP::getGenericType($mapped))->toBe('string')
            ->and(TypePHP::getGenericType($distinctAges))->toBe(Dog::class);

        expect($seq->chunked(2)->count())->toBe(2)
            ->and($seq->windowed(2)->count())->toBe(2)
            ->and($seq->zipWithNext()->count())->toBe(2)
            ->and($seq->zip([1, 2])->toList()->count())->toBe(2);

        $grouped = $seq->groupBy(fn (Dog $d): int => $d->age);
        $counted = $seq->countBy(fn (Dog $d): int => $d->age);
        [$adults, $puppies] = $seq->partition(fn (Dog $d): bool => $d->age >= 3);

        expect($grouped->get(5)->count())->toBe(2)
            ->and($counted->toArray())->toBe([5 => 2, 1 => 1])
            ->and($adults->count())->toBe(2)
            ->and($puppies->count())->toBe(1)
            ->and(TypePHP::getGenericType($adults))->toBe(Dog::class)
            ->and(TypePHP::getGenericType($puppies))->toBe(Dog::class);

        /** @var Sequence<Dog> $once */
        $once = sequenceOf([new Dog('Solo')], constrainOnce: true);
        expect($once->first()->name)->toBe('Solo');
        expect(fn () => $once->first())->toThrow(NonReplayableSourceException::class);
    });

    test('self-preserving domain collections return base collections with reified types on element-type-changing transforms', function () {
        $dogs = new DogImmutableList([new Dog('Rex', 5), new Dog('Buddy', 2)]);

        // Element-type-changing transform must escape to plain ImmutableList<string>
        $names = $dogs->map(fn (Dog $d): string => $d->name);
        expect($names)->toBeInstanceOf(ImmutableList::class)
            ->and($names)->not->toBeInstanceOf(DogImmutableList::class)
            ->and($names->toArray())->toBe(['Rex', 'Buddy'])
            ->and(TypePHP::getGenericType($names))->toBe('string');

        $dogMap = new DogImmutableMap(['a' => new Dog('Rex', 5)]);

        $agesMap = $dogMap->mapValues(fn (Dog $d): int => $d->age);
        $byAgeMap = $dogMap->mapKeys(fn (Dog $d): int => $d->age);

        expect($agesMap)->toBeInstanceOf(ImmutableMap::class)
            ->and($agesMap)->not->toBeInstanceOf(DogImmutableMap::class)
            ->and(TypePHP::getGenericType($agesMap, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($agesMap, 'V'))->toBe('int')
            ->and($byAgeMap)->toBeInstanceOf(ImmutableMap::class)
            ->and($byAgeMap)->not->toBeInstanceOf(DogImmutableMap::class)
            ->and(TypePHP::getGenericType($byAgeMap, 'K'))->toBe('int')
            ->and(TypePHP::getGenericType($byAgeMap, 'V'))->toBe(Dog::class);
    });
});
