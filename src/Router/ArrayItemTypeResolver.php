<?php

namespace Tochka\JsonRpc\Router;

use Tochka\JsonRpc\Attributes\ArrayOf;
use Tochka\JsonRpc\Exceptions\JsonPrcRouterException;

class ArrayItemTypeResolver
{
    /**
     * @return class-string|null
     * @throws JsonPrcRouterException
     */
    public function resolve(\ReflectionProperty $property): string|null
    {
        $attribute = $property->getAttributes(ArrayOf::class)[0] ?? null;
        if (!$attribute) {
            return null;
        }

        $name = $property->getDeclaringClass()->getName() . '::$' . $property->getName();
        $type = $property->getType();
        if (!$type instanceof \ReflectionNamedType || $type->getName() !== 'array') {
            throw new JsonPrcRouterException('ArrayOf requires an array property: ' . $name);
        }

        try {
            $item = $attribute->newInstance()->item;
        } catch (\Error $error) {
            throw new JsonPrcRouterException('Invalid ArrayOf on ' . $name . ': ' . $error->getMessage());
        }

        if (!class_exists($item)) {
            throw new JsonPrcRouterException('ArrayOf class ' . $item . ' not found on ' . $name);
        }

        $class = new \ReflectionClass($item);
        if (!$class->isInstantiable() || $class->isInternal()) {
            throw new JsonPrcRouterException('ArrayOf requires a concrete DTO class on ' . $name);
        }

        return $class->getName();
    }
}
