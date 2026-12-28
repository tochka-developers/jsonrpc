<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Attributes\ArrayOf;

class RecursiveCollection
{
    #[ArrayOf(item: RecursiveCollection::class)]
    public array $children;
}
