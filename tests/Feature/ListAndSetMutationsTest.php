<?php

declare(strict_types=1);

use Noctud\Collection\Exception\UnsupportedOperationException;
use Noctud\Collection\List\ImmutableList;
use Noctud\Collection\List\MutableList;
use Noctud\Collection\Set\ImmutableSet;
use Noctud\Collection\Set\MutableSet;
use Tests\Fixtures\Collections\DogImmutableSet;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Cat;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\listOf;
use function Noctud\Collection\mutableListOf;
use function Noctud\Collection\mutableSetOf;
use function Noctud\Collection\setOf;

describe('Noctud Full List & Set Mutation Surfaces', function () {
    test('supports full ImmutableList mutations, widening, and ArrayAccess immutability', function () {
        $rex = new Dog('Rex', 5);
        $pup = new Dog('Pup', 1);
        $buddy = new Dog('Buddy', 4);

        /** @var ImmutableList<Dog> $list */
        $list = listOf([$rex, $pup, $buddy]);

        $widenedFirst = $list->addFirst(new Cat('FirstCat'));
        $widenedAll = $list->addAll([new Cat('ExtraCat')]);
        $widenedSet = $list->set(1, new Cat('ReplacedCat'));
        $removedAt = $list->removeAt(1);
        $removedIf = $list->removeIf(fn (Dog $d): bool => $d->age < 3);
        $removedAll = $list->removeAll([$pup]);
        $retainedAll = $list->retainAll([$rex, $buddy]);
        $removedFirst = $list->removeFirst();
        $removedLast = $list->removeLast();

        expect($widenedFirst->count())->toBe(4)
            ->and($widenedAll->count())->toBe(4)
            ->and($widenedSet->get(1))->toBeInstanceOf(Cat::class)
            ->and($removedAt->count())->toBe(2)
            ->and($removedIf->count())->toBe(2)
            ->and($removedAll->count())->toBe(2)
            ->and($retainedAll->count())->toBe(2)
            ->and($removedFirst->first())->toBe($pup)
            ->and($removedLast->last())->toBe($pup)
            ->and(isset($list[0]))->toBeTrue()
            ->and(isset($list[99]))->toBeFalse();

        foreach ([$removedAt, $removedIf, $removedAll, $retainedAll, $removedFirst, $removedLast] as $derived) {
            expect(TypePHP::getGenericType($derived))->toBe(Dog::class);
            expect(fn () => $derived->contains(new Car()))->toThrow(TypeError::class, Dog::class);
        }

        expect(fn () => $list->removeAll([new Car()]))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $list->retainAll([new Car()]))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $list[0] = new Dog('No'))->toThrow(UnsupportedOperationException::class);
        expect(function () use ($list) {
            unset($list[0]);
        })->toThrow(UnsupportedOperationException::class);

        /** @var ImmutableList<int> $jsonList */
        $jsonList = listOf([1, 2, 3]);
        expect(json_encode($jsonList))->toBe('[1,2,3]');
    });

    test('supports full MutableList mutations, index queries, and in-place sorting', function () {
        $rex = new Dog('Rex', 5);
        $pup = new Dog('Pup', 1);
        $buddy = new Dog('Buddy', 4);

        /** @var MutableList<Dog> $list */
        $list = mutableListOf([$rex, $pup, $buddy, $rex]);

        expect($list->indexOf($rex))->toBe(0)
            ->and($list->lastIndexOf($rex))->toBe(3)
            ->and($list->indexOfFirst(fn (Dog $d): bool => $d->age === 1))->toBe(1)
            ->and($list->indexOfLast(fn (Dog $d): bool => $d->age >= 4))->toBe(3);

        $list->removeElement($rex);
        expect($list->count())->toBe(3)
            ->and($list->first())->toBe($pup);

        $list->add($rex);
        $list->removeEvery($rex);
        expect($list->count())->toBe(2);

        $list->sortBy(fn (Dog $d): int => $d->age);
        expect($list->first())->toBe($pup);

        $list->sortByDesc(fn (Dog $d): int => $d->age);
        expect($list->first())->toBe($buddy);

        $list->sortWith(fn (Dog $a, Dog $b): int => $a->name <=> $b->name);
        expect($list->first())->toBe($buddy);

        $list->removeAt(0);
        expect($list->count())->toBe(1);

        $list->addAll([$rex, $buddy]);
        $list->removeIf(fn (Dog $d): bool => $d->age === 1);
        $list->retainAll([$rex, $buddy]);
        $list->removeAll([$buddy]);
        unset($list[0]);
        expect($list->isEmpty())->toBeTrue();

        $list->addAll([$rex, $pup, $buddy]);
        $list->removeFirst();
        $list->removeLast();
        expect($list->single())->toBe($pup);

        $list->clear();
        expect($list->isEmpty())->toBeTrue();

        expect(fn () => $list->removeElement(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $list->removeEvery(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $list->removeAll([new Car()]))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $list->retainAll([new Car()]))->toThrow(TypeError::class, Dog::class);
    });

    test('supports ImmutableSet & MutableSet mutations, Set::groupBy() returning ImmutableSet buckets, and DogImmutableSet escape hatch', function () {
        $rex = new Dog('Rex', 5);
        $max = new Dog('Max', 5);
        $pup = new Dog('Pup', 1);

        /** @var ImmutableSet<Dog> $set */
        $set = setOf([$rex, $max, $pup]);

        $widened = $set->add(new Cat('Mittens'));
        $movedFirst = $set->addFirst($pup);
        $widenedAll = $set->addAll([new Cat('Extra')]);
        $removedEl = $set->removeElement($max);
        $removedIf = $set->removeIf(fn (Dog $d): bool => $d->age < 3);
        $removedFirst = $set->removeFirst();
        $removedLast = $set->removeLast();

        expect($widened->count())->toBe(4)
            ->and($movedFirst->first())->toBe($pup)
            ->and($widenedAll->count())->toBe(4)
            ->and($removedEl->count())->toBe(2)
            ->and($removedIf->count())->toBe(2)
            ->and($removedFirst->count())->toBe(2)
            ->and($removedLast->count())->toBe(2);

        // Set::groupBy() without valueTransform groups into ImmutableSet<E>
        $groupedSets = $set->groupBy(fn (Dog $d): int => $d->age);
        expect($groupedSets->get(5))->toBeInstanceOf(ImmutableSet::class)
            ->and($groupedSets->get(5)->count())->toBe(2)
            ->and(TypePHP::getGenericType($groupedSets->get(5)))->toBe(Dog::class);

        // Set::groupBy() with valueTransform groups into ImmutableList<V>
        $groupedNames = $set->groupBy(
            fn (Dog $d): int => $d->age,
            fn (Dog $d): string => $d->name,
        );
        expect($groupedNames->get(5)->toArray())->toBe(['Rex', 'Max']);

        // MutableSet in-place ordering & mutations
        /** @var MutableSet<Dog> $mutSet */
        $mutSet = mutableSetOf([$rex, $pup, $max]);
        $mutSet->sortBy(fn (Dog $d): int => $d->age);
        expect($mutSet->first())->toBe($pup);
        $mutSet->sortByDesc(fn (Dog $d): int => $d->age);
        expect($mutSet->last())->toBe($pup);
        $mutSet->sortWith(fn (Dog $a, Dog $b): int => $a->name <=> $b->name);
        expect($mutSet->first())->toBe($max);
        $mutSet->reverse();
        expect($mutSet->last())->toBe($max);
        $mutSet->shuffle();
        expect($mutSet->count())->toBe(3);

        $mutSet->removeElement($max);
        $mutSet->removeIf(fn (Dog $d): bool => $d->age === 1);
        $mutSet->removeFirst();
        $mutSet->removeLast();
        $mutSet->clear();
        expect($mutSet->isEmpty())->toBeTrue();

        // SelfPreservingImmutableSetLogic escape hatch on map()
        $domainSet = new DogImmutableSet([$rex, $pup]);
        $namesSet = $domainSet->map(fn (Dog $d): string => $d->name);
        expect($namesSet)->toBeInstanceOf(ImmutableSet::class)
            ->and($namesSet)->not->toBeInstanceOf(DogImmutableSet::class)
            ->and($namesSet->toArray())->toBe(['Rex', 'Pup'])
            ->and(TypePHP::getGenericType($namesSet))->toBe('string');
    });
});
