<?php

declare(strict_types=1);

use Noctud\Collection\List\MutableList;
use Noctud\Collection\Map\MutableMap;
use Noctud\Collection\Set\MutableSet;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use function Noctud\Collection\mutableListOf;
use function Noctud\Collection\mutableMapOf;
use function Noctud\Collection\mutableSetOf;

describe('Noctud Tracked Collections Reified Generics', function () {
    test('MutableTrackedList enforces generic type E while tracking $changed', function () {
        /** @var MutableList<Dog> $list */
        $list = mutableListOf();
        $tracked = $list->tracked();

        $result = $tracked->add(new Dog('Rex'));
        expect($result->changed)->toBeTrue()
            ->and($list->count())->toBe(1);

        expect(fn () => $tracked->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $tracked->set(0, new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('MutableTrackedSet enforces generic type E while tracking $changed', function () {
        /** @var MutableSet<Dog> $set */
        $set = mutableSetOf();
        $tracked = $set->tracked();
        $rex = new Dog('Rex');

        expect($tracked->add($rex)->changed)->toBeTrue()
            ->and($tracked->add($rex)->changed)->toBeFalse();

        expect(fn () => $tracked->add(new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('MutableTrackedMap enforces K and V while tracking $changed', function () {
        /** @var MutableMap<string, Dog> $map */
        $map = mutableMapOf();
        $tracked = $map->tracked();
        $rex = new Dog('Rex');

        expect($tracked->put('a', $rex)->changed)->toBeTrue()
            ->and($tracked->put('a', $rex)->changed)->toBeFalse();

        expect(fn () => $tracked->put('b', new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $tracked->put(123, new Dog('BadKey')))
            ->toThrow(TypeError::class, 'string');
    });
});
