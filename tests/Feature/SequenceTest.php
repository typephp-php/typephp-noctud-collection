<?php

declare(strict_types=1);

use Noctud\Collection\Sequence\Sequence;
use Tests\Fixtures\Domain\Car;
use Tests\Fixtures\Domain\Dog;
use TypePHP\Exception\TypeError;
use TypePHP\TypePHP;
use function Noctud\Collection\generateSequence;
use function Noctud\Collection\sequenceOf;

describe('Noctud\Collection\Sequence<E> Reified Generics', function () {
    test('enforces generic type E on sequenceOf() pipelines and terminals', function () {
        /** @var Sequence<Dog> $seq */
        $seq = sequenceOf([
            new Dog('Rex', 5),
            new Dog('Pup', 1),
            new Dog('Buddy', 4),
        ]);

        expect(TypePHP::getGenericType($seq))->toBe(Dog::class);

        $names = $seq
            ->filter(fn (Dog $dog): bool => $dog->age >= 4)
            ->map(fn (Dog $dog): string => $dog->name)
            ->toList();

        expect($names->toArray())->toBe(['Rex', 'Buddy']);

        expect(fn () => $seq->contains(new Car()))
            ->toThrow(TypeError::class, Dog::class);
    });

    test('rejects mismatched source data on Sequence<Dog>', function () {
        expect(function () {
            /** @var Sequence<Dog> $seq */
            $seq = sequenceOf([new Car()]);

            return $seq;
        })->toThrow(TypeError::class);
    });

    test('works with generateSequence() lazy streams', function () {
        /** @var Sequence<positive-int> $numbers */
        $numbers = generateSequence(1, fn (int $n): ?int => $n < 5 ? $n + 1 : null);

        $result = $numbers->takeFirst(3)->toArray();
        expect($result)->toBe([1, 2, 3]);
    });
});
