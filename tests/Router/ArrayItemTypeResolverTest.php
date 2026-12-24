<?php

namespace Tochka\JsonRpc\Tests\Router;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Tochka\JsonRpc\Router\ArrayItemTypeResolver;
use Tochka\JsonRpc\Tests\TestParams\ArrayItemTypes;
use Tochka\JsonRpc\Tests\TestParams\CollectionItem;

#[CoversClass(ArrayItemTypeResolver::class)]
class ArrayItemTypeResolverTest extends TestCase
{
    /**
     * @throws \ReflectionException
     */
    #[DataProvider('providerAnnotations')]
    public function testResolve(string $property, ?string $expected): void
    {
        $resolver = new ArrayItemTypeResolver();
        $this->assertSame($expected, $resolver->resolve(new ReflectionProperty(ArrayItemTypes::class, $property)));
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string|null}>
     */
    public static function providerAnnotations(): iterable
    {
        foreach (['generic', 'indexed', 'keyed', 'list', 'qualified', 'nullable', 'union'] as $name) {
            yield $name => [$name, CollectionItem::class];
        }
        foreach (['strings', 'mixedItems', 'unknown', 'objects', 'plain'] as $name) {
            yield $name => [$name, null];
        }
    }
}
