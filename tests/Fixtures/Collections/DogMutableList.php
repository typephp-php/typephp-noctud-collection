<?php

declare(strict_types=1);

namespace Tests\Fixtures\Collections;

use Noctud\Collection\List\ArrayList\MutableArrayList;
use Tests\Fixtures\Domain\Dog;

/**
 * @extends MutableArrayList<Dog>
 */
class DogMutableList extends MutableArrayList
{
}
