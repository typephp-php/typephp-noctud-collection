<?php

declare(strict_types=1);

use Noctud\Collection\Exception\NonReplayableSourceException;
use Noctud\Collection\Sequence\Sequence;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Cat;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\generateSequence;
use function Noctud\Collection\sequenceOf;

describe('Noctud Sequence Full API, Replayability & Laziness', function () {
    test('reifies Sequence across filterNotNull, filterInstanceOf, mapNotNull, flatMap, flatten, dropFirst, takeWhile, dropWhile, distinct, and onEach', function () {
        /** @var Sequence<Dog|null> $nullable */
        $nullable = sequenceOf([new Dog('Rex', 5), null, new Dog('Pup', 1)]);
        $nonNull = $nullable->filterNotNull();
        expect($nonNull->count())->toBe(2)
            ->and(TypePHP::getGenericType($nonNull))->toBe(Dog::class);
        expect(fn () => $nonNull->contains(null))->toThrow(TypeError::class, Dog::class);

        /** @var Sequence<Dog|Cat> $pets */
        $pets = sequenceOf([new Dog('Rex', 5), new Cat('Mittens'), new Dog('Buddy', 4)]);
        $onlyDogs = $pets->filterInstanceOf(Dog::class);
        expect($onlyDogs->count())->toBe(2)
            ->and(TypePHP::getGenericType($onlyDogs))->toBe(Dog::class);
        expect(fn () => $onlyDogs->contains(new Cat()))->toThrow(TypeError::class, Dog::class);

        $seniorNames = $onlyDogs->mapNotNull(fn (Dog $d): ?string => $d->age >= 5 ? $d->name : null);
        expect($seniorNames->toArray())->toBe(['Rex'])
            ->and(TypePHP::getGenericType($seniorNames))->toBe('string');

        /** @var Closure(string): list<string> $split */
        $split = fn (string $s): array => str_split($s);
        $letters = $seniorNames->flatMap($split);
        expect($letters->toArray())->toBe(['R', 'e', 'x'])
            ->and(TypePHP::getGenericType($letters))->toBe('string');

        /** @var Sequence<list<Dog>> $nested */
        $nested = sequenceOf([[new Dog('A')], [new Dog('B')]]);
        $flattened = $nested->flatten();
        expect($flattened->count())->toBe(2)
            ->and(TypePHP::getGenericType($flattened))->toBe(Dog::class);

        $rex = new Dog('Rex', 5);
        $pup = new Dog('Pup', 1);
        $buddy = new Dog('Buddy', 4);

        /** @var Sequence<Dog> $dogs */
        $dogs = sequenceOf([$rex, $pup, $buddy, $rex]);

        $tapped = [];
        $pipeline = $dogs
            ->distinct()
            ->dropFirst(0)
            ->takeWhile(fn (Dog $d): bool => $d->age >= 1)
            ->dropWhile(fn (Dog $d): bool => $d->age === 5)
            ->onEach(function (Dog $d) use (&$tapped): void {
                $tapped[] = $d->name;
            });

        // Lazy: onEach has not run yet
        expect($tapped)->toBe([])
            ->and(TypePHP::getGenericType($pipeline))->toBe(Dog::class);

        expect($pipeline->toArray())->toBe([$pup, $buddy])
            ->and($tapped)->toBe(['Pup', 'Buddy']);
    });

    test('executes all Sequence terminals and conversions with reification', function () {
        $rex = new Dog('Rex', 5);
        $pup = new Dog('Pup', 1);
        $buddy = new Dog('Buddy', 6);

        /** @var Sequence<Dog> $seq */
        $seq = sequenceOf([$rex, $pup, $buddy]);

        $visited = [];
        $seq->forEach(function (Dog $d) use (&$visited): void {
            $visited[] = $d->name;
        });

        expect($visited)->toBe(['Rex', 'Pup', 'Buddy'])
            ->and($seq->first())->toBe($rex)
            ->and($seq->firstOrNull())->toBe($rex)
            ->and($seq->last())->toBe($buddy)
            ->and($seq->lastOrNull())->toBe($buddy)
            ->and($seq->elementAt(1))->toBe($pup)
            ->and($seq->elementAtOrNull(-1))->toBeNull()
            ->and($seq->find(fn (Dog $d): bool => $d->age >= 5))->toBe($rex)
            ->and($seq->findLast(fn (Dog $d): bool => $d->age >= 5))->toBe($buddy)
            ->and($seq->expect(fn (Dog $d): bool => $d->age === 1))->toBe($pup)
            ->and($seq->expectLast(fn (Dog $d): bool => $d->age >= 5))->toBe($buddy)
            ->and($seq->isEmpty())->toBeFalse()
            ->and($seq->isNotEmpty())->toBeTrue()
            ->and($seq->all(fn (Dog $d): bool => $d->age > 0))->toBeTrue()
            ->and($seq->any(fn (Dog $d): bool => $d->age === 6))->toBeTrue()
            ->and($seq->none(fn (Dog $d): bool => $d->age > 10))->toBeTrue()
            ->and($seq->count())->toBe(3)
            ->and($seq->countWhere(fn (Dog $d): bool => $d->age >= 5))->toBe(2)
            ->and($seq->fold(0, fn (int $acc, Dog $d): int => $acc + $d->age))->toBe(12)
            ->and($seq->reduce(fn (Dog $a, Dog $b): Dog => $a->age >= $b->age ? $a : $b))->toBe($buddy)
            ->and($seq->reduceOrNull(fn (Dog $a, Dog $b): Dog => $a->age >= $b->age ? $a : $b))->toBe($buddy)
            ->and($seq->sum(fn (Dog $d): int => $d->age))->toBe(12)
            ->and($seq->avg(fn (Dog $d): int => $d->age))->toBe(4.0)
            ->and($seq->avgOrNull(fn (Dog $d): int => $d->age))->toBe(4.0)
            ->and($seq->min(fn (Dog $d): int => $d->age))->toBe($pup)
            ->and($seq->minOrNull(fn (Dog $d): int => $d->age))->toBe($pup)
            ->and($seq->max(fn (Dog $d): int => $d->age))->toBe($buddy)
            ->and($seq->maxOrNull(fn (Dog $d): int => $d->age))->toBe($buddy)
            ->and($seq->minOf(fn (Dog $d): int => $d->age))->toBe(1)
            ->and($seq->minOfOrNull(fn (Dog $d): int => $d->age))->toBe(1)
            ->and($seq->maxOf(fn (Dog $d): int => $d->age))->toBe(6)
            ->and($seq->maxOfOrNull(fn (Dog $d): int => $d->age))->toBe(6)
            ->and($seq->joinToString(', ', '', '', 2, '...', fn (Dog $d): string => $d->name))->toBe('Rex, Pup, ...');

        /** @var Sequence<Dog> $single */
        $single = sequenceOf([$rex]);
        expect($single->single())->toBe($rex)
            ->and($single->singleOrNull())->toBe($rex);

        $asSet = $seq->toSet();
        $asMap = $seq->toMap(fn (Dog $d): string => $d->name);
        [$left, $right] = $seq->zip([1, 2, 3])->unzip();

        expect(TypePHP::getGenericType($asSet))->toBe(Dog::class)
            ->and(TypePHP::getGenericType($asMap, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($asMap, 'V'))->toBe(Dog::class)
            ->and($left->count())->toBe(3)
            ->and($right->toArray())->toBe([1, 2, 3]);
    });

    test('enforces Generator single-pass, Closure producer replay, and infinite sequence short-circuiting', function () {
        $gen = (static function (): Generator {
            yield new Dog('Once');
        })();

        /** @var Sequence<Dog> $singlePass */
        $singlePass = sequenceOf($gen);
        expect($singlePass->first()->name)->toBe('Once');
        expect(fn () => $singlePass->first())->toThrow(NonReplayableSourceException::class);

        $calls = 0;
        /** @var Sequence<Dog> $producer */
        $producer = sequenceOf(function () use (&$calls): array {
            $calls++;

            return [new Dog("Pass{$calls}")];
        });

        expect($producer->first()->name)->toBe('Pass1')
            ->and($producer->first()->name)->toBe('Pass2')
            ->and($calls)->toBe(2);

        // Infinite sequence short-circuits lazily without hanging
        /** @var Sequence<positive-int> $infinite */
        $infinite = generateSequence(1, fn (int $n): int => $n + 1);

        expect($infinite->takeWhile(fn (int $n): bool => $n <= 4)->toArray())->toBe([1, 2, 3, 4])
            ->and($infinite->find(fn (int $n): bool => $n === 5))->toBe(5)
            ->and($infinite->any(fn (int $n): bool => $n === 3))->toBeTrue()
            ->and($infinite->elementAt(4))->toBe(5)
            ->and($infinite->joinToString(',', '', '', 3, '...'))->toBe('1,2,3,...');
    });
});
