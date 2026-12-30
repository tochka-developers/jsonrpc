<?php

namespace Tochka\JsonRpc\Attributes;

#[\Attribute(\Attribute::TARGET_PARAMETER|\Attribute::TARGET_PROPERTY)]
readonly class ArrayOf
{
    /**
     * @param class-string $item
     */
    public function __construct(
        public string $item,
    ) {
    }
}
