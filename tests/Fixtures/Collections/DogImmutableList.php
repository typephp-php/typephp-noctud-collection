<?php

declare(strict_types=1);

namespace Tests\Fixtures\Collections;

use Noctud\Collection\List\ArrayList\ArrayIndexStore;
use Noctud\Collection\List\ImmutableList;
use Noctud\Collection\List\SelfPreservingImmutableListLogic;
use Tests\Fixtures\Domain\Dog;

/**
 * @implements ImmutableList<Dog>
 */
class DogImmutableList implements ImmutableList
{
    /** @use SelfPreservingImmutableListLogic<Dog> */
    use SelfPreservingImmutableListLogic;

    /**
     * @param iterable<Dog> $data
     */
    public function __construct(iterable $data = [])
    {
        $this->store = new ArrayIndexStore($data);
    }

    public function adults(): self
    {
        return $this->filter(static fn (Dog $dog): bool => $dog->age >= 3);
    }
}
