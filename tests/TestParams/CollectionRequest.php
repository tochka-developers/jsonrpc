<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Attributes\ArrayOf;

class CollectionRequest
{
    #[ArrayOf(item: CollectionItem::class)]
    public array $items;

    #[ArrayOf(item: MappedRequestObject::class)]
    public array $mapped = [];

    #[ArrayOf(item: CollectionItem::class)]
    public ?array $optional = [];

    /** @var array<string> */
    public array $labels = [];

    /** @var CollectionItem[] */
    public array $raw = [];
}
