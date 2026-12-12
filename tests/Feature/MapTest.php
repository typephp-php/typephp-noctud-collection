<?php

declare(strict_types=1);

use Noctud\Collection\Map\ImmutableMap;
use Noctud\Collection\Map\MutableMap;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Dog;
use Tests\Fixtures\Domain\DogId;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\mapOf;
use function Noctud\Collection\mapOfPairs;
use function Noctud\Collection\mutableMapOf;
use function Noctud\Collection\mutableMapOfPairs;

describe('Noctud\Collection\Map<K, V> Reified Generics', function () {
    test('enforces both K and V on MutableMap put(), putIfAbsent(), putFirst(), getOrPut(), and ArrayAccess', function () {
        /** @var MutableMap<string, Dog> $map */
        $map = mutableMapOf();

        $map->put('primary', new Dog('Alpha'));
        $map['secondary'] = new Dog('Beta');
        $map->putIfAbsent('tertiary', new Dog('Gamma'));
        $map->putFirst('lead', new Dog('Leader'));
        $computed = $map->getOrPut('computed', fn (): Dog => new Dog('Computed'));

        expect($map->count())->toBe(5)
            ->and($computed->name)->toBe('Computed')
            ->and(TypePHP::getGenericType($map, 'K'))->toBe('string')
            ->and(TypePHP::getGenericType($map, 'V'))->toBe(Dog::class);

        expect(fn () => $map->put('bad_value', new Car()))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $map->put(123, new Dog('NumericKey')))
            ->toThrow(TypeError::class, 'string');

        expect(fn () => $map[123] = new Dog('NumericArrayAccess'))
            ->toThrow(TypeError::class, 'string');

        expect(fn () => $map['bad_array_access'] = new Car())
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $map->putAll(['x' => new Car()]))
            ->toThrow(TypeError::class, Dog::class);

        expect(fn () => $map->putAllPairs([[999, new Dog('BadPairKey')]]))
            ->toThrow(TypeError::class, 'string');
    });

    test('supports Hashable object keys in MutableMap<DogId, Dog>', function () {
        /** @var MutableMap<DogId, Dog> $map */
        $map = mutableMapOfPairs([
            [new DogId(1), new Dog('Rex')],
        ]);

        $map->put(new DogId(2), new Dog('Buddy'));

        expect($map->count())->toBe(2)
            ->and($map->get(new DogId(1))->name)->toBe('Rex')
            ->and(TypePHP::getGenericType($map, 'K'))->toBe(DogId::class)
            ->and(TypePHP::getGenericType($map, 'V'))->toBe(Dog::class);

        expect(fn () => $map->put('not-a-dog-id', new Dog('Invalid')))
            ->toThrow(TypeError::class, DogId::class);

        expect(fn () => $map->put(new DogId(3), new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('enforces key and value types on ImmutableMap and live views ($keys, $values, $entries)', function () {
        /** @var ImmutableMap<string, Dog> $map */
        $map = mapOf([
            'a' => new Dog('Rex', 5),
            'b' => new Dog('Pup', 1),
        ]);

        expect($map->keys->toArray())->toBe(['a', 'b'])
            ->and($map->values->count())->toBe(2)
            ->and($map->entries->count())->toBe(2);

        $filtered = $map->filter(fn (Dog $dog, string $key): bool => $dog->age > 2 && $key === 'a');
        expect($filtered->count())->toBe(1)
            ->and($filtered->get('a')->name)->toBe('Rex');

        expect(function () {
            /** @var ImmutableMap<string, Dog> $bad */
            $bad = mapOfPairs([[1, new Dog('WrongKey')]]);

            return $bad;
        })->toThrow(TypeError::class);
    });
});
