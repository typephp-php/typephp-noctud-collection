<?php

declare(strict_types=1);

use Noctud\Collection\List\MutableList;
use Noctud\Collection\Map\MutableMap;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Cat;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\mutableListOf;
use function Noctud\Collection\mutableMapOf;

describe('Advanced TypePHP Types & Cloning on Noctud Collections', function () {
    test('enforces positive-int constraint on MutableList<positive-int>', function () {
        /** @var MutableList<positive-int> $scores */
        $scores = mutableListOf();
        $scores->add(100);

        expect($scores->count())->toBe(1);

        expect(fn () => $scores->add(-50))
            ->toThrow(TypeError::class, 'positive-int');

        expect(fn () => $scores->add(0))
            ->toThrow(TypeError::class, 'positive-int');
    });

    test('enforces complex array shapes on MutableList<array{id: positive-int, name: non-empty-string}>', function () {
        /** @var MutableList<array{id: positive-int, name: non-empty-string}> $users */
        $users = mutableListOf();
        $users->add(['id' => 10, 'name' => 'Alice']);

        expect($users->count())->toBe(1);

        expect(fn () => $users->add(['id' => -1, 'name' => 'Alice']))
            ->toThrow(TypeError::class, "['id'] must be of type positive-int");

        expect(fn () => $users->add(['id' => 10, 'name' => '']))
            ->toThrow(TypeError::class, "['name'] must be of type non-empty-string");
    });

    test('enforces union generics on MutableList<Dog|Cat>', function () {
        /** @var MutableList<Dog|Cat> $pets */
        $pets = mutableListOf();

        $pets->add(new Dog('Rover'));
        $pets->add(new Cat('Mittens'));

        expect($pets->count())->toBe(2);

        expect(fn () => $pets->add(new Car()))
            ->toThrow(TypeError::class);
    });

    test('enforces refined scalar keys and values on MutableMap<non-empty-string, positive-int>', function () {
        /** @var MutableMap<non-empty-string, positive-int> $counts */
        $counts = mutableMapOf();

        $counts->put('apples', 5);
        expect($counts->get('apples'))->toBe(5);

        expect(fn () => $counts->put('', 5))
            ->toThrow(TypeError::class, 'non-empty-string');

        expect(fn () => $counts->put('oranges', 0))
            ->toThrow(TypeError::class, 'positive-int');
    });

    test('preserves generic type bindings in WeakMap when collection is cloned', function () {
        /** @var MutableList<Dog> $original */
        $original = mutableListOf([new Dog('Alpha')]);

        $cloned = clone $original;
        $cloned->add(new Dog('Beta'));

        expect($cloned->count())->toBe(2)
            ->and(TypePHP::getGenericType($cloned))->toBe(Dog::class);

        expect(fn () => $cloned->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });
});
