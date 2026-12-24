<?php

namespace Tochka\JsonRpc\Router;

use phpDocumentor\Reflection\DocBlock\Tags\Var_;
use phpDocumentor\Reflection\DocBlockFactory;
use phpDocumentor\Reflection\DocBlockFactoryInterface;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Context;
use phpDocumentor\Reflection\Types\ContextFactory;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Null_;
use phpDocumentor\Reflection\Types\Object_;

class ArrayItemTypeResolver
{
    private DocBlockFactoryInterface|null $factory = null;

    /** @var array<class-string, Context> */
    private array $contexts = [];

    /**
     * @return class-string|null
     * @throws \ReflectionException
     */
    public function resolve(\ReflectionProperty $property): string|null
    {
        $comment = $property->getDocComment();
        if (!$comment || !str_contains($comment, '@var')) {
            return null;
        }

        $class = $property->getDeclaringClass();
        $context = $this->contexts[$class->getName()] ??= (new ContextFactory())->createFromReflector($class);
        $this->factory ??= DocBlockFactory::createInstance();
        $tag = $this->factory->create($comment, $context)->getTagsByName('var')[0] ?? null;
        if (!$tag instanceof Var_) {
            return null;
        }

        $type = $tag->getType();
        if ($type instanceof Nullable) {
            $type = $type->getActualType();
        } elseif ($type instanceof Compound && !$type->has(2)) {
            if ($type->get(0) instanceof Null_) {
                $type = $type->get(1);
            } elseif ($type->get(1) instanceof Null_) {
                $type = $type->get(0);
            }
        }

        if (!$type instanceof Array_ || !$type->getValueType() instanceof Object_) {
            return null;
        }

        $name = ltrim((string)$type->getValueType()->getFqsen(), '\\');
        if (!class_exists($name)) {
            return null;
        }

        $item = new \ReflectionClass($name);
        return $item->isInstantiable() && !$item->isInternal() ? $item->getName() : null;
    }
}
