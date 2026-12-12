<?php

declare(strict_types=1);

namespace Tests\Fixtures\Collections;

use Noctud\Collection\Map\HashMap\HashKeyValueStore;
use Noctud\Collection\Map\ImmutableMap;
use Noctud\Collection\Map\SelfPreservingImmutableMapLogic;
use Tests\Fixtures\Domain\Dog;

/**
 * @implements ImmutableMap<string, Dog>
 */
class DogImmutableMap implements ImmutableMap
{
    /** @use SelfPreservingImmutableMapLogic<string, Dog> */
    use SelfPreservingImmutableMapLogic;

    /**
     * @param iterable<string, Dog> $data
     */
    public function __construct(iterable $data = [])
    {
        $this->store = HashKeyValueStore::fromAssoc($data);
    }
}
