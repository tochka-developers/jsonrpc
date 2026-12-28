<?php

namespace Tochka\JsonRpc\Tests\TestParams;

use Tochka\JsonRpc\Exceptions\JsonRpcInvalidParameterException;
use Tochka\JsonRpc\Router\RouteParam;
use Tochka\JsonRpc\Traits\WithDataMap;

class MappedRequestObject
{
    use WithDataMap;

    public array|object $input;

    /**
     * Preserve the input supplied to a custom mapper.
     */
    public static function dataMap(RouteParam $param, array|object $data): self
    {
        if (isset($data->city) && !is_string($data->city)) {
            throw new JsonRpcInvalidParameterException('type', 'city');
        }

        $object = new self();
        $object->input = $data;

        return $object;
    }
}
