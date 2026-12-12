<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domain;

use Noctud\Collection\Hashable;

final readonly class DogId implements Hashable
{
    public function __construct(
        public int $id
    ) {}

    public function identity(): int
    {
        return $this->id;
    }
}
