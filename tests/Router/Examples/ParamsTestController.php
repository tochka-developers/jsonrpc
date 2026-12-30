<?php

namespace Tochka\JsonRpc\Tests\Router\Examples;

use Tochka\JsonRpc\Attributes\ApiDI;
use Tochka\JsonRpc\Attributes\ApiParams;
use Tochka\JsonRpc\Attributes\ArrayOf;
use Tochka\JsonRpc\Support\JsonRpcRequest;
use Tochka\JsonRpc\Tests\TestParams\MappedRequestObject;
use Tochka\JsonRpc\Tests\TestParams\ObjectWithValidation;
use Tochka\JsonRpc\Tests\TestParams\RecursiveGroup;
use Tochka\JsonRpc\Tests\TestParams\RequestGroup;
use Tochka\JsonRpc\Tests\TestParams\RequestObject;
use Tochka\JsonRpc\Tests\TestParams\TestAbstractClass;

class ParamsTestController
{
    public function apiParams(#[ApiParams] RequestObject $one, #[ApiDI] JsonRpcRequest $request): void
    {
    }

    public function apiObject(RequestObject $one): void
    {
    }

    public function apiMappedParams(#[ApiParams] MappedRequestObject $one): void
    {
    }

    public function group(#[ApiParams] RequestGroup $group): void
    {
    }

    public function groups(#[ArrayOf(item: RequestGroup::class)] ?array $groups = [], array $raw = []): void
    {
    }

    public function validated(#[ArrayOf(ObjectWithValidation::class)] array $items): void
    {
    }

    public function invalidType(#[ArrayOf(RequestGroup::class)] string $items): void
    {
    }

    public function invalidClass(#[ArrayOf('MissingItem')] array $items): void
    {
    }

    public function abstractItem(#[ArrayOf(TestAbstractClass::class)] array $items): void
    {
    }

    public function recursive(#[ArrayOf(RecursiveGroup::class)] array $items): void
    {
    }

    public function mapped(#[ArrayOf(MappedRequestObject::class)] array $items): void
    {
    }
}
