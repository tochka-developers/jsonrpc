<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Attributes\ArrayOf;

class ArrayItemTypes
{
    public array $plain;

    #[ArrayOf(item: CollectionItem::class)]
    public ?array $items;

    #[ArrayOf(item: CollectionItem::class)]
    public string $invalidType;

    #[ArrayOf(item: MissingClass::class)]
    public array $missingClass;

    #[ArrayOf(item: TestAbstractClass::class)]
    public array $abstractClass;

    #[ArrayOf]
    public array $missingItem;

    #[ArrayOf(item: [])]
    public array $invalidItem;

    #[ArrayOf(item: CollectionItem::class)]
    #[ArrayOf(item: CollectionItem::class)]
    public array $duplicate;
}
