<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Tests\TestParams\CollectionItem as Entry;

class ArrayItemTypes
{
    /** @var array<Entry> */
    public array $generic;

    /** @var array<int, Entry> */
    public array $indexed;

    /** @var array<string, Entry> */
    public array $keyed;

    /** @var list<Entry> */
    public array $list;

    /** @var \Tochka\JsonRpc\Tests\TestParams\CollectionItem[] */
    public array $qualified;

    /** @var ?Entry[] */
    public ?array $nullable;

    /** @var null|Entry[] */
    public ?array $union;

    /** @var array<int, string> */
    public array $strings;

    /** @var array<Entry|null> */
    public array $mixedItems;

    /** @var MissingClass[] */
    public array $unknown;

    /** @var \stdClass[] */
    public array $objects;

    public array $plain;
}
