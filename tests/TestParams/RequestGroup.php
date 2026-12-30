<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Attributes\ArrayOf;

class RequestGroup
{
    #[ArrayOf(RequestChildObject::class)]
    public array $items;
}
