<?php

declare(strict_types=1);

use Noctud\Collection\Set\ImmutableSet;
use Noctud\Collection\Set\MutableSet;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\mutableSetOf;
use function Noctud\Collection\setOf;

describe('Noctud\Collection\Set Reified Generics', function () {
    test('enforces generic type E on MutableSet while deduplicating elements', function () {
        /** @var MutableSet<Dog> $dogSet */
        $dogSet = mutableSetOf();
        $dog1 = new Dog('Rex');
        $dog2 = new Dog('Buddy');

        $dogSet->add($dog1);
        $dogSet->add($dog1);
        $dogSet->addFirst($dog2);

        expect($dogSet->count())->toBe(2)
            ->and($dogSet->first())->toBe($dog2)
            ->and(TypePHP::getGenericType($dogSet))->toBe(Dog::class);

        expect(fn () => $dogSet->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $dogSet->addFirst(new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $dogSet->addAll([new Car()]))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('rejects mismatched initial data on ImmutableSet<Dog>', function () {
        /** @var ImmutableSet<Dog> $dogs */
        $dogs = setOf([new Dog('Rex')]);
        expect($dogs->count())->toBe(1)
            ->and(TypePHP::getGenericType($dogs))->toBe(Dog::class);

        expect(function () {
            /** @var ImmutableSet<Dog> $invalid */
            $invalid = setOf([new Car()]);

            return $invalid;
        })->toThrow(TypeError::class);
    });
});
