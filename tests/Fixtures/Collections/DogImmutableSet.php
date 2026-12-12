<?php

declare(strict_types=1);

namespace Tests\Fixtures\Collections;

use Noctud\Collection\Set\HashSet\HashElementStore;
use Noctud\Collection\Set\ImmutableSet;
use Noctud\Collection\Set\SelfPreservingImmutableSetLogic;
use Tests\Fixtures\Domain\Dog;

/**
 * @implements ImmutableSet<Dog>
 */
class DogImmutableSet implements ImmutableSet
{
    /** @use SelfPreservingImmutableSetLogic<Dog> */
    use SelfPreservingImmutableSetLogic;

    /**
     * @param iterable<Dog> $data
     */
    public function __construct(iterable $data = [])
    {
        $this->store = new HashElementStore($data);
    }
}
