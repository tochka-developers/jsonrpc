<?php

namespace Tochka\JsonRpc\Tests\Router;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Tochka\JsonRpc\Exceptions\JsonPrcRouterException;
use Tochka\JsonRpc\Router\ArrayItemTypeResolver;
use Tochka\JsonRpc\Tests\TestParams\ArrayItemTypes;
use Tochka\JsonRpc\Tests\TestParams\CollectionItem;

#[CoversClass(ArrayItemTypeResolver::class)]
class ArrayItemTypeResolverTest extends TestCase
{
    /**
     * @throws \ReflectionException
     */
    #[DataProvider('providerProperties')]
    public function testResolve(string $property, ?string $expected): void
    {
        $resolver = new ArrayItemTypeResolver();
        $this->assertSame($expected, $resolver->resolve(new ReflectionProperty(ArrayItemTypes::class, $property)));
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|null}>
     */
    public static function providerProperties(): iterable
    {
        yield 'attribute' => ['items', CollectionItem::class];
        yield 'plain array' => ['plain', null];
    }

    /**
     * @throws \ReflectionException
     */
    #[DataProvider('providerInvalidProperties')]
    public function testInvalidProperty(string $property): void
    {
        $this->expectException(JsonPrcRouterException::class);
        $this->expectExceptionMessage(ArrayItemTypes::class . '::$' . $property);
        $resolver = new ArrayItemTypeResolver();
        $resolver->resolve(new ReflectionProperty(ArrayItemTypes::class, $property));
    }

    public static function providerInvalidProperties(): array
    {
        return [
            'missing item' => ['missingItem'],
            'invalid item' => ['invalidItem'],
            'duplicate attribute' => ['duplicate'],
            'property type' => ['invalidType'],
            'missing class' => ['missingClass'],
            'abstract class' => ['abstractClass'],
        ];
    }
}
