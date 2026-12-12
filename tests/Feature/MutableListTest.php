<?php

declare(strict_types=1);

use Noctud\Collection\List\MutableList;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Cat;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\mutableListOf;

describe('Noctud\Collection\List\MutableList<E> Reified Generics', function () {
    test('enforces generic type E on add(), addFirst(), addAll(), set(), and ArrayAccess', function () {
        /** @var MutableList<Dog> $dogs */
        $dogs = mutableListOf();

        $dogs->add(new Dog('Rex'));
        $dogs->addFirst(new Dog('Alpha'));
        $dogs->addAll([new Dog('Buddy')]);
        $dogs[] = new Dog('Max');
        $dogs[0] = new Dog('Chief');
        $dogs->set(1, new Dog('Bolt'));

        expect($dogs->count())->toBe(4)
            ->and(TypePHP::getGenericType($dogs))->toBe(Dog::class)
            ->and($dogs->first()->name)->toBe('Chief')
            ->and($dogs->last()->name)->toBe('Max');

        expect(fn () => $dogs->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $dogs->addFirst(new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $dogs->addAll([new Dog('Ok'), new Cat()]))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $dogs->set(0, new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $dogs[] = new Cat())
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $dogs[0] = new Car())
            ->toThrow(TypeError::class, Dog::class);
    });

    test('infers generic type E from initial elements in mutableListOf()', function () {
        $dogs = mutableListOf([new Dog('Rex')]);

        expect(TypePHP::getGenericType($dogs))->toBe(Dog::class);

        $dogs->add(new Dog('Buddy'));
        expect($dogs->count())->toBe(2);

        expect(fn () => $dogs->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('rejects mismatched initial data against @var MutableList<Dog>', function () {
        expect(function () {
            /** @var MutableList<Dog> $dogs */
            $dogs = mutableListOf([new Car()]);

            return $dogs;
        })->toThrow(TypeError::class);
    });

    test('enforces generic types in filter() and map() transformations', function () {
        /** @var MutableList<Dog> $dogs */
        $dogs = mutableListOf([
            new Dog('Rex', 5),
            new Dog('Pup', 1),
        ]);

        $filtered = $dogs->filter(fn (Dog $dog): bool => $dog->age > 2);
        $names = $filtered->map(fn (Dog $dog): string => $dog->name);

        expect($filtered->count())->toBe(1)
            ->and($filtered->first()->name)->toBe('Rex')
            ->and($names->toArray())->toBe(['Rex']);
    });
});
