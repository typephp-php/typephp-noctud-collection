<?php

declare(strict_types=1);

use Tests\Fixtures\Collections\DogImmutableList;
use Tests\Fixtures\Collections\DogImmutableMap;
use Tests\Fixtures\Collections\DogImmutableSet;
use Tests\Fixtures\Collections\DogMutableList;
use Tests\Fixtures\Collections\DogMutableSet;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;

describe('Custom Subclasses & Self-Preserving Domain Collections', function () {
    test('DogMutableList (@extends MutableArrayList<Dog>) inherits and enforces Dog', function () {
        $dogs = new DogMutableList();
        $dogs->add(new Dog('Rex'));

        expect($dogs->count())->toBe(1)
            ->and(TypePHP::getGenericType($dogs))->toBe(Dog::class);

        expect(fn () => $dogs->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('DogMutableSet (@extends MutableHashSet<Dog>) inherits and enforces Dog', function () {
        $dogs = new DogMutableSet();
        $dogs->add(new Dog('UniqueDog'));

        expect($dogs->count())->toBe(1)
            ->and(TypePHP::getGenericType($dogs))->toBe(Dog::class);

        expect(fn () => $dogs->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('DogImmutableList (SelfPreservingImmutableListLogic) strictly enforces Dog on add() and preserves static type', function () {
        $dogs = new DogImmutableList([new Dog('Rex', 5), new Dog('Pup', 1)]);
        $adults = $dogs->adults();
        $moreDogs = $adults->add(new Dog('Max', 4));

        expect($adults)->toBeInstanceOf(DogImmutableList::class)
            ->and($adults->count())->toBe(1)
            ->and($moreDogs)->toBeInstanceOf(DogImmutableList::class)
            ->and($moreDogs->count())->toBe(2);

        expect(fn () => $dogs->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => new DogImmutableList([new Car()]))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('DogImmutableSet (SelfPreservingImmutableSetLogic) strictly enforces Dog on add() and union()', function () {
        $dogs = new DogImmutableSet([new Dog('Rex')]);
        $more = $dogs->add(new Dog('Buddy'));

        expect($more)->toBeInstanceOf(DogImmutableSet::class)
            ->and($more->count())->toBe(2);

        expect(fn () => $dogs->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $dogs->union([new Car()]))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('DogImmutableMap (SelfPreservingImmutableMapLogic) strictly enforces <string, Dog> on put()', function () {
        $map = new DogImmutableMap(['a' => new Dog('Rex')]);
        $updated = $map->put('b', new Dog('Buddy'));

        expect($updated)->toBeInstanceOf(DogImmutableMap::class)
            ->and($updated->count())->toBe(2);

        expect(fn () => $map->put('c', new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $map->put(123, new Dog('BadKey')))
            ->toThrow(TypeError::class, 'string');
    });
});
