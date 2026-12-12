<?php

declare(strict_types=1);

namespace Tests\Fixtures\Collections;

use Noctud\Collection\Set\HashSet\MutableHashSet;
use Tests\Fixtures\Domain\Dog;

/**
 * @extends MutableHashSet<Dog>
 */
class DogMutableSet extends MutableHashSet
{
}
