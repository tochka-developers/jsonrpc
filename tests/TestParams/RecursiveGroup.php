<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Attributes\ArrayOf;

class RecursiveGroup
{
    #[ArrayOf(self::class)]
    public array $children;
}
