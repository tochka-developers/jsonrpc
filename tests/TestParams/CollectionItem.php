<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Attributes\ApiValidation;

class CollectionItem
{
    #[ApiValidation('required|string')]
    public string $name;

    public ?TestEnumString $status = null;

    /** @var list<RequestChildObject> */
    public array $children = [];
}
