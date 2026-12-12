<?php

declare(strict_types=1);

use Noctud\Collection\List\ImmutableList;
use Noctud\Collection\List\MutableList;
use Noctud\Collection\Map\ImmutableMap;
use Noctud\Collection\Set\ImmutableSet;
use Noctud\Collection\Set\MutableSet;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Cat;
use Tests\Fixtures\Domain\Dog;
use Tests\Fixtures\Domain\DogId;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\listOf;
use function Noctud\Collection\mutableListOf;
use function Noctud\Collection\mutableSetOf;
use function Noctud\Collection\setOf;

describe('Noctud Transformations & Generic Reification', function () {
    test('preserves and re-infers reified types across filter, map, mapNotNull, flatMap, and flatten', function () {
        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([
            new Dog('Rex', 5),
            new Dog('Pup', 1),
            new Dog('Buddy', 4),
        ]);

        $adults = $dogs->filter(fn(Dog $d): bool => $d->age >= 4);
        expect($adults->count())->toBe(2)
            ->and(TypePHP::getGenericType($adults))->toBe(Dog::class);
        expect(fn() => $adults->contains(new Car()))->toThrow(TypeError::class, Dog::class);

        $names = $adults->map(fn(Dog $d): string => $d->name);
        expect($names->toArray())->toBe(['Rex', 'Buddy'])
            ->and(TypePHP::getGenericType($names))->toBe('string');
        expect(fn() => $names->contains(123))->toThrow(TypeError::class, 'string');

        $seniorNames = $dogs->mapNotNull(fn(Dog $d): ?string => $d->age >= 5 ? $d->name : null);
        expect($seniorNames->toArray())->toBe(['Rex'])
            ->and(TypePHP::getGenericType($seniorNames))->toBe('string');

        /** @var Closure(string): list<string> $split */
        $split = fn(string $name): array => str_split($name);
        $letters = $seniorNames->flatMap($split);
        expect($letters->toArray())->toBe(['R', 'e', 'x'])
            ->and(TypePHP::getGenericType($letters))->toBe('string');

        /** @var ImmutableList<list<Dog>> $nested */
        $nested = listOf([[new Dog('Rex')], [new Dog('Buddy')]]);
        $flattened = $nested->flatten();
        expect($flattened->count())->toBe(2)
            ->and(TypePHP::getGenericType($flattened))->toBe(Dog::class);
    });

    test('narrows reified types with filterNotNull() and filterInstanceOf()', function () {
        /** @var ImmutableList<Dog|null> $nullableDogs */
        $nullableDogs = listOf([new Dog('Rex'), null, new Dog('Buddy')]);

        $nonNull = $nullableDogs->filterNotNull();
        expect($nonNull->count())->toBe(2)
            ->and(TypePHP::getGenericType($nonNull))->toBe(Dog::class);
        expect(fn() => $nonNull->contains(null))->toThrow(TypeError::class, Dog::class);

        /** @var ImmutableList<Dog|Cat> $pets */
        $pets = listOf([new Dog('Rex'), new Cat('Mittens'), new Dog('Buddy')]);

        $onlyDogs = $pets->filterInstanceOf(Dog::class);
        expect($onlyDogs->count())->toBe(2)
            ->and(TypePHP::getGenericType($onlyDogs))->toBe(Dog::class);
        expect(fn() => $onlyDogs->contains(new Cat('Mittens')))->toThrow(TypeError::class, Dog::class);
    });

    test('preserves reified E across slicing, take*, drop*, distinct*, and partition()', function () {
        $rex = new Dog('Rex', 5);
        $pup = new Dog('Pup', 1);
        $buddy = new Dog('Buddy', 4);

        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([$rex, $pup, $buddy, $rex]);

        $sliced = $dogs->slice(0, 2);
        $taken = $dogs->takeFirst(2);
        $dropped = $dogs->dropFirst(1);
        $takenLast = $dogs->takeLast(2);
        $droppedLast = $dogs->dropLast(1);
        $takenWhile = $dogs->takeWhile(fn(Dog $d): bool => $d->age >= 1);
        $droppedWhile = $dogs->dropWhile(fn(Dog $d): bool => $d->age > 2);
        $takenLastWhile = $dogs->takeLastWhile(fn(Dog $d): bool => $d->age >= 4);
        $droppedLastWhile = $dogs->dropLastWhile(fn(Dog $d): bool => $d->age >= 4);
        $distinct = $dogs->distinct();
        $distinctByAge = $dogs->distinctBy(fn(Dog $d): int => $d->age);

        foreach (
            [
                $sliced,
                $taken,
                $dropped,
                $takenLast,
                $droppedLast,
                $takenWhile,
                $droppedWhile,
                $takenLastWhile,
                $droppedLastWhile,
                $distinct,
                $distinctByAge,
            ] as $derived
        ) {
            expect(TypePHP::getGenericType($derived))->toBe(Dog::class);
            expect(fn() => $derived->contains(new Car()))->toThrow(TypeError::class, Dog::class);
        }

        expect($distinct->count())->toBe(3)
            ->and($sliced->count())->toBe(2)
            ->and($droppedLastWhile->count())->toBe(2);

        [$adults, $puppies] = $dogs->partition(fn(Dog $d): bool => $d->age >= 3);
        expect($adults->count())->toBe(3)
            ->and($puppies->count())->toBe(1)
            ->and(TypePHP::getGenericType($adults))->toBe(Dog::class)
            ->and(TypePHP::getGenericType($puppies))->toBe(Dog::class);
    });

    test('supports chunked(), windowed(), zip(), zipWithNext(), and unzip()', function () {
        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([new Dog('A', 1), new Dog('B', 2), new Dog('C', 3)]);

        $chunks = $dogs->chunked(2);
        expect($chunks->count())->toBe(2)
            ->and($chunks->first()->count())->toBe(2)
            ->and($chunks->last()->count())->toBe(1);

        $windows = $dogs->windowed(2, 1, partialWindows: true);
        expect($windows->count())->toBe(3)
            ->and($windows->first()->count())->toBe(2)
            ->and($windows->last()->count())->toBe(1);

        $zipped = $dogs->zip(['first', 'second']);
        expect($zipped->count())->toBe(2)
            ->and($zipped->first()[0]->name)->toBe('A')
            ->and($zipped->first()[1])->toBe('first');

        $adjacent = $dogs->zipWithNext();
        expect($adjacent->count())->toBe(2)
            ->and($adjacent->first()[0]->name)->toBe('A')
            ->and($adjacent->first()[1]->name)->toBe('B');

        [$left, $right] = $zipped->unzip();
        expect($left->count())->toBe(2)
            ->and($right->toArray())->toBe(['first', 'second']);
    });

    test('reifies groupBy(), countBy(), toMap(), and toIndexedMap()', function () {
        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([
            new Dog('Rex', 5),
            new Dog('Max', 5),
            new Dog('Pup', 1),
        ]);

        $grouped = $dogs->groupBy(fn(Dog $d): int => $d->age);
        expect($grouped->count())->toBe(2)
            ->and($grouped->get(5)->count())->toBe(2)
            ->and(TypePHP::getGenericType($grouped, 'K'))->toBe('int');

        $groupedNames = $dogs->groupBy(
            fn(Dog $d): int => $d->age,
            fn(Dog $d): string => $d->name,
        );
        expect($groupedNames->get(5)->toArray())->toBe(['Rex', 'Max'])
            ->and(TypePHP::getGenericType($groupedNames, 'K'))->toBe('int');

        $counts = $dogs->countBy(fn(Dog $d): int => $d->age);
        expect($counts->toArray())->toBe([5 => 2, 1 => 1])
            ->and(TypePHP::getGenericType($counts, 'K'))->toBe('int')
            ->and(TypePHP::getGenericType($counts, 'V'))->toBe('int');

        $byName = $dogs->toMap(fn(Dog $d): string => $d->name);
        expect($byName->get('Rex')->age)->toBe(5)
            ->and(TypePHP::getGenericType($byName, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($byName, 'V'))->toBe(Dog::class);

        $ageByName = $dogs->toMap(
            fn(Dog $d): string => $d->name,
            fn(Dog $d): int => $d->age,
        );
        expect($ageByName->get('Pup'))->toBe(1)
            ->and(TypePHP::getGenericType($ageByName, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($ageByName, 'V'))->toBe('int');

        $indexed = $dogs->toIndexedMap();
        expect($indexed->get(0)->name)->toBe('Rex')
            ->and(TypePHP::getGenericType($indexed, 'K'))->toBe('int')
            ->and(TypePHP::getGenericType($indexed, 'V'))->toBe(Dog::class);
    });

    test('enforces set algebra (intersect, union, subtract), bulk removals, and Hashable deduplication', function () {
        $id1a = new DogId(1);
        $id1b = new DogId(1);
        $id2 = new DogId(2);
        $id3 = new DogId(3);

        /** @var MutableSet<DogId> $ids */
        $ids = mutableSetOf([$id1a, $id1b, $id2]);
        expect($ids->count())->toBe(2)
            ->and($ids->contains(new DogId(1)))->toBeTrue();

        expect(fn() => $ids->removeAll([new Car()]))->toThrow(TypeError::class, DogId::class);
        expect(fn() => $ids->retainAll([new Car()]))->toThrow(TypeError::class, DogId::class);

        $intersected = $ids->intersect([new DogId(2), $id3]);
        $subtracted = $ids->subtract([new DogId(1)]);
        $unioned = $ids->union([new Cat('Mittens')]);

        expect($intersected->count())->toBe(1)
            ->and($subtracted->count())->toBe(1)
            ->and($unioned->count())->toBe(3)
            ->and(TypePHP::getGenericType($intersected))->toBe(DogId::class)
            ->and(TypePHP::getGenericType($subtracted))->toBe(DogId::class);

        expect(fn() => $intersected->contains(new Car()))->toThrow(TypeError::class, DogId::class);
        expect(fn() => $subtracted->contains(new Car()))->toThrow(TypeError::class, DogId::class);

        expect(function () use ($unioned) {
            /** @var ImmutableSet<DogId> $strict */
            $strict = $unioned;

            return $strict;
        })->toThrow(TypeError::class);
    });

    test('preserves reification across toList(), toSet(), toImmutable(), and toMutable()', function () {
        /** @var MutableList<Dog> $list */
        $list = mutableListOf([new Dog('Rex')]);

        $asSet = $list->toSet();
        $asImmutable = $list->toImmutable();
        $asListFromSet = $asSet->toList();
        $asMutableSet = $asSet->toMutable();

        expect(TypePHP::getGenericType($asSet))->toBe(Dog::class)
            ->and(TypePHP::getGenericType($asImmutable))->toBe(Dog::class)
            ->and(TypePHP::getGenericType($asListFromSet))->toBe(Dog::class)
            ->and(TypePHP::getGenericType($asMutableSet))->toBe(Dog::class);

        expect(fn() => $asMutableSet->add(new Car()))->toThrow(TypeError::class, Dog::class);
    });
});
