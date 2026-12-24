<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Tests\TestParams\CollectionItem as Entry;

class CollectionRequest
{
    /** @var array<int, Entry> */
    public array $items;

    /** @var array<string, MappedRequestObject> */
    public array $mapped = [];

    /** @var Entry[]|null */
    public ?array $optional = [];

    /** @var array<string> */
    public array $labels = [];

    public array $raw = [];
}
