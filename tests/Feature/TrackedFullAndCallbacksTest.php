<?php

declare(strict_types=1);

use Noctud\Collection\List\ImmutableList;
use Noctud\Collection\List\MutableList;
use Noctud\Collection\Map\ImmutableMap;
use Noctud\Collection\Map\MutableMap;
use Noctud\Collection\Set\MutableSet;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\listOf;
use function Noctud\Collection\mapOf;
use function Noctud\Collection\mutableListOf;
use function Noctud\Collection\mutableMapOf;
use function Noctud\Collection\mutableSetOf;

describe('Noctud Full Tracked Mutations & Closure Contract Enforcement', function () {
    test('MutableTrackedList preserves reification and tracks $changed across all mutation methods', function () {
        $rex = new Dog('Rex', 5);
        $pup = new Dog('Pup', 1);
        $buddy = new Dog('Buddy', 4);

        /** @var MutableList<Dog> $list */
        $list = mutableListOf();
        $tracked = $list->tracked();

        expect($tracked->tracked())->toBe($tracked)
            ->and(TypePHP::getGenericType($tracked))->toBe(Dog::class);

        expect($tracked->addFirst($rex)->changed)->toBeTrue()
            ->and($tracked->addAll([])->changed)->toBeFalse()
            ->and($tracked->addAll([$pup, $buddy])->changed)->toBeTrue()
            ->and($tracked->set(0, $rex)->changed)->toBeFalse()
            ->and($tracked->sortBy(fn (Dog $d): int => $d->age)->changed)->toBeTrue()
            ->and($tracked->sortBy(fn (Dog $d): int => $d->age)->changed)->toBeFalse()
            ->and($tracked->reverse()->changed)->toBeTrue()
            ->and($tracked->removeElement(new Dog('Missing'))->changed)->toBeFalse()
            ->and($tracked->removeElement($pup)->changed)->toBeTrue()
            ->and($tracked->removeEvery(new Dog('Missing'))->changed)->toBeFalse()
            ->and($tracked->removeAt(0)->changed)->toBeTrue()
            ->and($tracked->removeIf(fn (Dog $d): bool => false)->changed)->toBeFalse()
            ->and($tracked->removeAll([new Dog('Missing')])->changed)->toBeFalse()
            ->and($tracked->retainAll([$buddy, $rex])->changed)->toBeFalse()
            ->and($tracked->removeFirst()->changed)->toBeTrue()
            ->and($tracked->removeLast()->changed)->toBeFalse()
            ->and($tracked->clear()->changed)->toBeFalse();

        $tracked[] = $rex;
        expect($tracked->changed)->toBeTrue();
        unset($tracked[0]);
        expect($tracked->changed)->toBeTrue();

        expect(fn () => $tracked->addFirst(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked->addAll([new Car()]))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked->removeElement(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked->removeEvery(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked->removeAll([new Car()]))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked->retainAll([new Car()]))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked[] = new Car())->toThrow(TypeError::class, Dog::class);
    });

    test('MutableTrackedSet preserves reification and tracks $changed across all mutation methods', function () {
        $rex = new Dog('Rex', 5);
        $pup = new Dog('Pup', 1);

        /** @var MutableSet<Dog> $set */
        $set = mutableSetOf();
        $tracked = $set->tracked();

        expect($tracked->tracked())->toBe($tracked)
            ->and(TypePHP::getGenericType($tracked))->toBe(Dog::class);

        expect($tracked->addFirst($rex)->changed)->toBeTrue()
            ->and($tracked->addFirst($rex)->changed)->toBeFalse()
            ->and($tracked->addAll([$rex])->changed)->toBeFalse()
            ->and($tracked->addAll([$pup])->changed)->toBeTrue()
            ->and($tracked->addFirst($pup)->changed)->toBeTrue()
            ->and($tracked->sortBy(fn (Dog $d): int => $d->age)->changed)->toBeFalse()
            ->and($tracked->reverse()->changed)->toBeTrue()
            ->and($tracked->removeElement(new Dog('Missing'))->changed)->toBeFalse()
            ->and($tracked->removeIf(fn (Dog $d): bool => false)->changed)->toBeFalse()
            ->and($tracked->removeAll([new Dog('Missing')])->changed)->toBeFalse()
            ->and($tracked->retainAll([$rex, $pup])->changed)->toBeFalse()
            ->and($tracked->removeFirst()->changed)->toBeTrue()
            ->and($tracked->removeLast()->changed)->toBeTrue()
            ->and($tracked->clear()->changed)->toBeFalse();

        expect(fn () => $tracked->addFirst(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked->addAll([new Car()]))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked->removeElement(new Car()))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked->removeAll([new Car()]))->toThrow(TypeError::class, Dog::class);
        expect(fn () => $tracked->retainAll([new Car()]))->toThrow(TypeError::class, Dog::class);
    });

    test('MutableTrackedMap preserves reification and tracks $changed across all mutation methods', function () {
        $rex = new Dog('Rex', 5);
        $pup = new Dog('Pup', 1);

        /** @var MutableMap<string, Dog|null> $map */
        $map = mutableMapOf();
        $tracked = $map->tracked();

        expect($tracked->tracked())->toBe($tracked)
            ->and(TypePHP::getGenericType($tracked, 'K'))->toBe('string');

        $computed = $tracked->getOrPut('a', fn (): Dog => $rex);
        expect($computed)->toBe($rex)
            ->and($tracked->changed)->toBeTrue();

        $existing = $tracked->getOrPut('a', fn (): Dog => $pup);
        expect($existing)->toBe($rex)
            ->and($tracked->changed)->toBeFalse();

        expect($tracked->putIfAbsent('a', $pup)->changed)->toBeFalse()
            ->and($tracked->putIfAbsent('b', $pup)->changed)->toBeTrue()
            ->and($tracked->putFirst('a', $rex)->changed)->toBeFalse()
            ->and($tracked->putFirst('b', $pup)->changed)->toBeTrue()
            ->and($tracked->putAll(['b' => $pup])->changed)->toBeFalse()
            ->and($tracked->putAllPairs([['c', null]])->changed)->toBeTrue()
            ->and($tracked->sortByKey()->changed)->toBeTrue()
            ->and($tracked->sortByKey()->changed)->toBeFalse()
            ->and($tracked->reverse()->changed)->toBeTrue()
            ->and($tracked->removeNullValues()->changed)->toBeTrue()
            ->and($tracked->removeNullValues()->changed)->toBeFalse()
            ->and($tracked->remove('missing')->changed)->toBeFalse()
            ->and($tracked->removeIf(fn (?Dog $d, string $k): bool => false)->changed)->toBeFalse()
            ->and($tracked->removeIfKey(fn (string $k): bool => false)->changed)->toBeFalse()
            ->and($tracked->removeIfValue(fn (?Dog $d): bool => false)->changed)->toBeFalse()
            ->and($tracked->removeFirst()->changed)->toBeTrue()
            ->and($tracked->removeLast()->changed)->toBeTrue()
            ->and($tracked->clear()->changed)->toBeFalse();

        $tracked['x'] = $rex;
        expect($tracked->changed)->toBeTrue();
        unset($tracked['x']);
        expect($tracked->changed)->toBeTrue();

        expect(fn () => $tracked->getOrPut('bad', fn (): Car => new Car()))->toThrow(TypeError::class);
        expect(fn () => $tracked->putIfAbsent('bad', new Car()))->toThrow(TypeError::class);
        expect(fn () => $tracked->putFirst(123, $rex))->toThrow(TypeError::class, 'string');
        expect(fn () => $tracked->putAll(['bad' => new Car()]))->toThrow(TypeError::class);
        expect(fn () => $tracked->putAllPairs([[123, $rex]]))->toThrow(TypeError::class, 'string');
        expect(fn () => $tracked[123] = $rex)->toThrow(TypeError::class, 'string');
    });

    test('enforces closure parameter and return type contracts on higher-order methods', function () {
        /** @var ImmutableList<Dog> $dogs */
        $dogs = listOf([new Dog('Rex', 5), new Dog('Pup', 1)]);

        // Wrong callback parameter type
        expect(fn () => $dogs->filter(fn (Car $c): bool => true))
            ->toThrow(TypeError::class);

        // Wrong callback return type
        expect(fn () => $dogs->filter(fn (Dog $d): string => 'yes'))
            ->toThrow(TypeError::class);

        expect(fn () => $dogs->all(fn (Dog $d): int => 1))
            ->toThrow(TypeError::class);

        expect(fn () => $dogs->sortedWith(fn (Dog $a, Dog $b): string => '0'))
            ->toThrow(TypeError::class);

        expect(fn () => $dogs->reduce(fn (Dog $a, Dog $b): Car => new Car()))
            ->toThrow(TypeError::class);

        /** @var ImmutableMap<string, Dog> $map */
        $map = mapOf(['a' => new Dog('Rex', 5)]);

        expect(fn () => $map->filterKeys(fn (int $k): bool => true))
            ->toThrow(TypeError::class);

        expect(fn () => $map->filter(fn (Dog $d, string $k): string => 'nope'))
            ->toThrow(TypeError::class);
    });
});
