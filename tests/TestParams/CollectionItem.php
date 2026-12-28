<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Attributes\ApiValidation;
use Tochka\JsonRpc\Attributes\ArrayOf;

class CollectionItem
{
    #[ApiValidation('required|string')]
    public string $name;

    public ?TestEnumString $status = null;

    public ?RequestChildObject $details = null;

    public ?MappedRequestObject $location = null;

    #[ArrayOf(item: RequestChildObject::class)]
    public array $children = [];
}
