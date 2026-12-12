<?php

declare(strict_types=1);

use Noctud\Collection\List\ImmutableList;
use Noctud\Collection\List\MutableList;
use Noctud\Collection\Set\ImmutableSet;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\listOf;
use function Noctud\Collection\mutableListOf;
use function Noctud\Collection\setOf;

describe('Noctud Aggregations, Terminals & Ordering Reification', function () {
    test('enforces E on contains(), containsAll(), and validates element accessors', function () {
        $rex = new Dog('Rex', 5);
        $buddy = new Dog('Buddy', 2);

        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([$rex, $buddy]);

        expect($dogs->first())->toBe($rex)
            ->and($dogs->firstOrNull())->toBe($rex)
            ->and($dogs->last())->toBe($buddy)
            ->and($dogs->lastOrNull())->toBe($buddy)
            ->and($dogs->get(0))->toBe($rex)
            ->and($dogs->getOrNull(99))->toBeNull()
            ->and($dogs->getOrDefault(99, $buddy))->toBe($buddy)
            ->and($dogs->getOrCompute(99, fn (): Dog => $rex))->toBe($rex)
            ->and($dogs->elementAt(1))->toBe($buddy)
            ->and($dogs->elementAtOrNull(-1))->toBeNull()
            ->and($dogs->random())->toBeInstanceOf(Dog::class)
            ->and($dogs->contains($rex))->toBeTrue()
            ->and($dogs->containsAll([$rex, $buddy]))->toBeTrue();

        expect(fn () => $dogs->contains(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $dogs->containsAll([$rex, new Car()]))->toThrow(TypeError::class, Dog::class);

        /** @var ImmutableSet<Dog> $singleDog */
        $singleDog = setOf([$rex]);
        expect($singleDog->single())->toBe($rex)
            ->and($singleDog->singleOrNull())->toBe($rex)
            ->and($singleDog->elementAt(0))->toBe($rex);
    });

    test('executes find, expect, all, any, none, countWhere, onEach, and forEach with typed callbacks', function () {
        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([
            new Dog('Rex', 5),
            new Dog('Pup', 1),
            new Dog('Buddy', 4),
        ]);

        expect($dogs->find(fn (Dog $d): bool => $d->age >= 4)?->name)->toBe('Rex')
            ->and($dogs->findLast(fn (Dog $d): bool => $d->age >= 4)?->name)->toBe('Buddy')
            ->and($dogs->expect(fn (Dog $d): bool => $d->age === 1)->name)->toBe('Pup')
            ->and($dogs->expectLast(fn (Dog $d): bool => $d->age >= 4)->name)->toBe('Buddy')
            ->and($dogs->all(fn (Dog $d): bool => $d->age > 0))->toBeTrue()
            ->and($dogs->any(fn (Dog $d): bool => $d->age === 5))->toBeTrue()
            ->and($dogs->none(fn (Dog $d): bool => $d->age > 10))->toBeTrue()
            ->and($dogs->countWhere(fn (Dog $d): bool => $d->age >= 4))->toBe(2);

        $visited = [];
        $same = $dogs->onEach(function (Dog $d, int $i) use (&$visited): void {
            $visited[] = "{$i}:{$d->name}";
        });
        expect($same)->toBe($dogs)
            ->and($visited)->toBe(['0:Rex', '1:Pup', '2:Buddy']);

        $names = [];
        $dogs->forEach(function (Dog $d) use (&$names): void {
            $names[] = $d->name;
        });
        expect($names)->toBe(['Rex', 'Pup', 'Buddy']);
    });

    test('computes fold, reduce, sum, avg, min, max, minOf, maxOf, and joinToString', function () {
        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([
            new Dog('Rex', 5),
            new Dog('Pup', 1),
            new Dog('Buddy', 6),
        ]);

        $totalAge = $dogs->fold(0, fn (int $acc, Dog $d): int => $acc + $d->age);
        $oldest = $dogs->reduce(fn (Dog $a, Dog $b): Dog => $a->age >= $b->age ? $a : $b);
        $oldestOrNull = $dogs->reduceOrNull(fn (Dog $a, Dog $b): Dog => $a->age >= $b->age ? $a : $b);

        expect($totalAge)->toBe(12)
            ->and($oldest->name)->toBe('Buddy')
            ->and($oldestOrNull?->name)->toBe('Buddy')
            ->and($dogs->sum(fn (Dog $d): int => $d->age))->toBe(12)
            ->and($dogs->avg(fn (Dog $d): int => $d->age))->toBe(4.0)
            ->and($dogs->avgOrNull(fn (Dog $d): int => $d->age))->toBe(4.0)
            ->and($dogs->min(fn (Dog $d): int => $d->age)->name)->toBe('Pup')
            ->and($dogs->minOrNull(fn (Dog $d): int => $d->age)?->name)->toBe('Pup')
            ->and($dogs->max(fn (Dog $d): int => $d->age)->name)->toBe('Buddy')
            ->and($dogs->maxOrNull(fn (Dog $d): int => $d->age)?->name)->toBe('Buddy')
            ->and($dogs->minOf(fn (Dog $d): int => $d->age))->toBe(1)
            ->and($dogs->minOfOrNull(fn (Dog $d): int => $d->age))->toBe(1)
            ->and($dogs->maxOf(fn (Dog $d): int => $d->age))->toBe(6)
            ->and($dogs->maxOfOrNull(fn (Dog $d): int => $d->age))->toBe(6)
            ->and($dogs->joinToString(', ', '[', ']', -1, '...', fn (Dog $d): string => $d->name))->toBe('[Rex, Pup, Buddy]');

        /** @var ImmutableList<int> $nums */
        $nums = listOf([10, 20, 30]);
        expect($nums->sum())->toBe(60)
            ->and($nums->avg())->toBe(20.0)
            ->and($nums->min())->toBe(10)
            ->and($nums->max())->toBe(30)
            ->and($nums->joinToString('-'))->toBe('10-20-30');
    });

    test('preserves reified E across immutable and mutable ordering operations', function () {
        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([
            new Dog('Charlie', 3),
            new Dog('Alpha', 1),
            new Dog('Bravo', 2),
        ]);

        $byAge = $dogs->sortedBy(fn (Dog $d): int => $d->age);
        $byAgeDesc = $dogs->sortedByDesc(fn (Dog $d): int => $d->age);
        $withCmp = $dogs->sortedWith(fn (Dog $a, Dog $b): int => $a->name <=> $b->name);
        $reversed = $dogs->reversed();
        $shuffled = $dogs->shuffled();

        expect($byAge->map(fn (Dog $d): string => $d->name)->toArray())->toBe(['Alpha', 'Bravo', 'Charlie'])
            ->and($byAgeDesc->map(fn (Dog $d): string => $d->name)->toArray())->toBe(['Charlie', 'Bravo', 'Alpha'])
            ->and($withCmp->map(fn (Dog $d): string => $d->name)->toArray())->toBe(['Alpha', 'Bravo', 'Charlie'])
            ->and($reversed->first()->name)->toBe('Bravo');

        foreach ([$byAge, $byAgeDesc, $withCmp, $reversed, $shuffled] as $ordered) {
            expect(TypePHP::getGenericType($ordered))->toBe(Dog::class);
            expect(fn () => $ordered->contains(new Car()))->toThrow(TypeError::class, Dog::class);
        }

        /** @var MutableList<int> $mutableNums */
        $mutableNums = mutableListOf([3, 1, 2]);
        $mutableNums->sort();
        expect($mutableNums->toArray())->toBe([1, 2, 3])
            ->and(TypePHP::getGenericType($mutableNums))->toBe('int');

        $mutableNums->sortDesc();
        expect($mutableNums->toArray())->toBe([3, 2, 1]);

        $mutableNums->reverse();
        expect($mutableNums->toArray())->toBe([1, 2, 3]);

        $mutableNums->shuffle();
        expect($mutableNums->count())->toBe(3);

        expect(fn () => $mutableNums->add('not-an-int'))->toThrow(TypeError::class, 'int');
    });
});
