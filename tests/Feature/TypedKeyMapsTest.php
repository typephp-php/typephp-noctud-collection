<?php

declare(strict_types=1);

use Noctud\Collection\Map\ImmutableMap;
use Noctud\Collection\Map\MutableMap;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use function Noctud\Collection\intMapOf;
use function Noctud\Collection\mutableIntMapOf;
use function Noctud\Collection\mutableStringMapOf;
use function Noctud\Collection\stringMapOf;

describe('Noctud IntMap & StringMap Reified Generics', function () {
    test('MutableIntMap enforces int keys and generic value type V', function () {
        /** @var MutableMap<int, Dog> $map */
        $map = mutableIntMapOf();

        $map->put(1, new Dog('Rex'));
        $map[2] = new Dog('Buddy');

        expect($map->count())->toBe(2)
            ->and($map->get(1)->name)->toBe('Rex');

        expect(fn () => $map->put(3, new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $map->put('invalid', new Dog('WrongKey')))
            ->toThrow(TypeError::class);
    });

    test('MutableStringMap enforces string keys and generic value type V', function () {
        /** @var MutableMap<string, Dog> $map */
        $map = mutableStringMapOf();

        $map->put('alpha', new Dog('Rex'));
        $map['beta'] = new Dog('Buddy');

        expect($map->count())->toBe(2)
            ->and($map->get('alpha')->name)->toBe('Rex');

        expect(fn () => $map->put('gamma', new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $map->put(42, new Dog('WrongKey')))
            ->toThrow(TypeError::class);
    });

    test('ImmutableIntMap and ImmutableStringMap validate initial data against @var', function () {
        /** @var ImmutableMap<int, Dog> $intMap */
        $intMap = intMapOf([1 => new Dog('Rex')]);
        expect($intMap->get(1)->name)->toBe('Rex');

        /** @var ImmutableMap<string, Dog> $stringMap */
        $stringMap = stringMapOf(['a' => new Dog('Buddy')]);
        expect($stringMap->get('a')->name)->toBe('Buddy');

        expect(function () {
            /** @var ImmutableMap<int, Dog> $bad */
            $bad = intMapOf([1 => new Car()]);

            return $bad;
        })->toThrow(TypeError::class);

        expect(function () {
            /** @var ImmutableMap<string, Dog> $bad */
            $bad = stringMapOf(['a' => new Car()]);

            return $bad;
        })->toThrow(TypeError::class);
    });
});
