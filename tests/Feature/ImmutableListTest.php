<?php

declare(strict_types=1);

use Noctud\Collection\List\ImmutableList;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Cat;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\listOf;

describe('Noctud\Collection\List\ImmutableList<E> Reified Generics', function () {
    test('infers E from listOf() and rejects mismatched @var assignment', function () {
        $ints = listOf([1, 2, 3]);
        expect(TypePHP::getGenericType($ints))->toBe('int');

        expect(function () {
            /** @var ImmutableList<int> $list */
            $list = listOf(['a', 'b', 'c']);

            return $list;
        })->toThrow(TypeError::class);
    });

    test('supports type widening on immutable add() and catches narrowing back to strict @var', function () {
        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([new Dog('Rex')]);

        $pets = $dogs->add(new Cat('Mittens'));
        expect($pets->count())->toBe(2);

        expect(function () use ($dogs) {
            /** @var ImmutableList<Dog> $stillDogs */
            $stillDogs = $dogs->add(new Cat('Mittens'));

            return $stillDogs;
        })->toThrow(TypeError::class);
    });

    test('enforces E on removeElement() and removeEvery()', function () {
        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([new Dog('Rex')]);

        expect(fn () => $dogs->removeElement(new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $dogs->removeEvery(new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('preserves generic type across toMutable() conversion', function () {
        /** @var ImmutableList<Dog> $immutable */
        $immutable = listOf([new Dog('Rex')]);

        $mutable = $immutable->toMutable();
        $mutable->add(new Dog('Buddy'));

        expect($mutable->count())->toBe(2)
            ->and(TypePHP::getGenericType($mutable))->toBe(Dog::class);

        expect(fn () => $mutable->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });
});
