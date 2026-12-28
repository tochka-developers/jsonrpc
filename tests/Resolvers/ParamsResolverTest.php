<?php

namespace Tochka\JsonRpc\Tests\Resolvers;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Tochka\JsonRpc\Exceptions\JsonRpcInvalidParametersException;
use Tochka\JsonRpc\Resolvers\ParamsResolver;
use Tochka\JsonRpc\Router\PropType;
use Tochka\JsonRpc\Router\Route;
use Tochka\JsonRpc\Router\RouteParam;
use Tochka\JsonRpc\Router\RouteParser;
use Tochka\JsonRpc\Support\JsonRpcParser;
use Tochka\JsonRpc\Support\JsonRpcRequest;
use Tochka\JsonRpc\Tests\Router\Examples\ParamsTestController;
use Tochka\JsonRpc\Tests\TestParams\CollectionItem;
use Tochka\JsonRpc\Tests\TestParams\MappedRequestObject;
use Tochka\JsonRpc\Tests\TestParams\RequestChildObject;
use Tochka\JsonRpc\Tests\TestParams\RequestObject;
use Tochka\JsonRpc\Tests\TestParams\TestEnumString;

#[CoversClass(ParamsResolver::class)]
class ParamsResolverTest extends TestCase
{
    /**
     * Verify routes cached before ArrayOf still resolve primitive parameters.
     */
    public function testLegacyRouteCache(): void
    {
        $route = new Route('test', ParamsTestController::class, 'collection');
        $param = new RouteParam('name', PropType::Primitive, ['string'], false);
        unset($param->itemParam);
        $route->addParam($param);
        $cached = unserialize(serialize($route));
        $request = $this->makeRequest(['name' => 'value']);

        $result = (new ParamsResolver($request))->resolve($cached->getParams(), $request->params);
        $this->assertSame(['name' => 'value'], $result);
    }

    /**
     * Verify JSON objects become typed items, including nested lists and custom mappings.
     */
    public function testCollection(): void
    {
        $item = (object)['name' => 'first', 'status' => 'open', 'children' => [(object)['bool' => true]]];
        $params = (object)[
            'items' => [$item, (object)['name' => 'second']],
            'mapped' => ['key' => $item],
            'optional' => [$item],
            'labels' => ['value'],
            'raw' => [$item],
        ];
        $request = $this->resolve('collection', $this->makeRequest($params))['request'];

        $this->assertContainsOnlyInstancesOf(CollectionItem::class, $request->items);
        $this->assertSame(['first', 'second'], array_column($request->items, 'name'));
        $this->assertSame(TestEnumString::Open, $request->items[0]->status);
        $this->assertNull($request->items[1]->status);
        $this->assertInstanceOf(RequestChildObject::class, $request->items[0]->children[0]);
        $this->assertTrue($request->items[0]->children[0]->bool);
        $this->assertSame($item, $request->mapped['key']->input);
        $this->assertInstanceOf(CollectionItem::class, $request->optional[0]);
        $this->assertSame($params->labels, $request->labels);
        $this->assertSame($params->raw, $request->raw);
    }

    /**
     * Verify named JSON entries retain their keys at each level.
     */
    public function testAssociativeCollection(): void
    {
        $request = (new JsonRpcParser())->parse(<<<'JSON'
            {
                "jsonrpc": "2.0",
                "id": 1,
                "method": "collection",
                "params": {
                    "items": {
                        "first": {"name": "A", "children": {"child": {"bool": true}}},
                        "second": {"name": "B"}
                    },
                    "mapped": {"custom": {"name": "C"}},
                    "optional": {}
                }
            }
            JSON)[0];

        $data = $this->resolve('collection', $request)['request'];

        $this->assertSame(['first', 'second'], array_keys($data->items));
        $this->assertContainsOnlyInstancesOf(CollectionItem::class, $data->items);
        $this->assertSame('B', $data->items['second']->name);
        $this->assertInstanceOf(RequestChildObject::class, $data->items['first']->children['child']);
        $this->assertTrue($data->items['first']->children['child']->bool);
        $this->assertSame($request->params->mapped->custom, $data->mapped['custom']->input);
        $this->assertSame([], $data->optional);
    }

    /**
     * Verify an array without ArrayOf still rejects a JSON object.
     */
    public function testPlainArrayRejectsObject(): void
    {
        $this->expectException(JsonRpcInvalidParametersException::class);
        $this->resolve('collection', $this->makeRequest(['items' => [], 'raw' => (object)[]]));
    }

    /**
     * Verify empty lists, defaults and explicit null remain distinct.
     */
    public function testEmptyCollection(): void
    {
        $request = $this->resolve('collection', $this->makeRequest(['items' => []]))['request'];
        $this->assertSame([], $request->items);
        $this->assertSame([], $request->optional);
        $request = $this->resolve('collection', $this->makeRequest(['items' => [], 'optional' => null]))['request'];
        $this->assertNull($request->optional);
    }

    /**
     * Verify invalid items report their exact index and property.
     */
    #[DataProvider('providerInvalidCollections')]
    public function testInvalidCollection(mixed $items, string $field): void
    {
        try {
            $this->resolve('collection', $this->makeRequest(['items' => $items]));
            $this->fail('Expected invalid parameters.');
        } catch (JsonRpcInvalidParametersException $exception) {
            $this->assertSame(JsonRpcInvalidParametersException::CODE_INVALID_PARAMETERS, $exception->getCode());
            $this->assertSame($field, $exception->getErrors()[0]->fieldName);
        }
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function providerInvalidCollections(): array
    {
        return [
            'container' => [false, 'items'],
            'scalar' => [[false], 'items.0'],
            'named scalar' => [(object)['first' => false], 'items.first'],
            'named missing field' => [(object)['second' => (object)[]], 'items.second.name'],
            'null' => [[null], 'items.0'],
            'required' => [[(object)['name' => 'first'], (object)[]], 'items.1.name'],
            'nested mapper' => [
                (object)['first' => (object)['name' => 'a', 'location' => (object)['city' => false]]],
                'items.first.location.city',
            ],
            'key with dot' => [(object)['a.b' => (object)[]], 'items.a\\.b.name'],
            'key with backslash' => [(object)['a\\b' => false], 'items.a\\\\b'],
            'nested object' => [
                [(object)['name' => 'a', 'details' => (object)['bool' => 1]]],
                'items.0.details.bool',
            ],
            'nested array' => [
                [(object)['name' => 'a', 'children' => [(object)['bool' => 1]]]],
                'items.0.children.0.bool',
            ],
        ];
    }

    /**
     * Verify root params populate the DTO alongside an injected request.
     */
    #[DataProvider('providerParams')]
    public function testRequestObject(array|object $params): void
    {
        $request = $this->makeRequest($params);
        $result = $this->resolve('apiParams', $request);

        $this->assertInstanceOf(RequestObject::class, $result['one']);
        $this->assertSame('value', $result['one']->string);
        $this->assertSame('other value', $result['one']->otherString);
        $this->assertInstanceOf(RequestChildObject::class, $result['one']->data);
        $this->assertTrue($result['one']->data->bool);
        $this->assertFalse($result['one']->data->otherBool);
        $this->assertSame($request, $result['request']);
    }

    /**
     * @return array<string, array{0: array|object}>
     */
    public static function providerParams(): array
    {
        $params = [
            'string' => 'value',
            'otherString' => 'other value',
            'data' => (object)['bool' => true, 'otherBool' => false],
        ];

        return [
            'object' => [(object)$params],
            'array' => [$params],
            'argument name collision' => [(object)[
                ...$params, 'one' => (object)['string' => 'incorrect nested value'],
            ]],
        ];
    }

    /**
     * Verify absent, null and empty nested data retain property defaults.
     */
    #[DataProvider('providerOptionalData')]
    public function testOptionalData(object $params, bool $hasData): void
    {
        $result = $this->resolve('apiParams', $this->makeRequest($params));
        $data = $result['one']->data;

        if ($hasData) {
            $this->assertInstanceOf(RequestChildObject::class, $data);
            $this->assertNull($data->bool);
            $this->assertNull($data->otherBool);
        } else {
            $this->assertNull($data);
        }
    }

    /**
     * @return array<string, array{0: object, 1: bool}>
     */
    public static function providerOptionalData(): array
    {
        $params = ['string' => 'string', 'otherString' => 'other value'];

        return [
            'absent' => [(object)$params, false],
            'null' => [(object)[...$params, 'data' => null], false],
            'empty object' => [(object)[...$params, 'data' => (object)[]], true],
        ];
    }

    /**
     * Verify invalid root and nested fields retain their validation errors.
     */
    #[DataProvider('providerInvalidParams')]
    public function testInvalidParams(object $params, string $code, string $field): void
    {
        try {
            $this->resolve('apiParams', $this->makeRequest($params));
            $this->fail('Expected invalid parameters.');
        } catch (JsonRpcInvalidParametersException $exception) {
            $errors = $exception->getErrors();
            $this->assertCount(1, $errors);
            $this->assertSame($code, $errors[0]->code);
            $this->assertSame($field, $errors[0]->fieldName);
        }
    }

    /**
     * @return array<string, array{0: object, 1: string, 2: string}>
     */
    public static function providerInvalidParams(): array
    {
        return [
            'missing string' => [(object)['otherString' => 'other value'], 'required', 'string'],
            'wrong string type' => [(object)['string' => 123, 'otherString' => 'other value'], 'type', 'string'],
            'null string' => [(object)['string' => null, 'otherString' => 'other value'], 'not_nullable', 'string'],
            'wrong data type' => [(object)['string' => 'string', 'otherString' => 'other value', 'data' => false], 'type', 'data'],
            'wrong nested type' => [(object)[
                'string' => 'string', 'otherString' => 'other value',
                'data' => (object)['bool' => 'yes'],
            ], 'type', 'bool'],
        ];
    }

    /**
     * Verify ordinary objects still resolve from the named parameter.
     */
    public function testOrdinaryObject(): void
    {
        $params = (object)['one' => (object)['string' => 'nested string', 'otherString' => 'other value']];
        $result = $this->resolve('apiObject', $this->makeRequest($params));

        $this->assertInstanceOf(RequestObject::class, $result['one']);
        $this->assertSame('nested string', $result['one']->string);
    }

    /**
     * Verify custom request mappers receive the complete original input.
     */
    #[DataProvider('providerParams')]
    public function testCustomDataMap(array|object $params): void
    {
        $result = $this->resolve('apiMappedParams', $this->makeRequest($params));

        $this->assertInstanceOf(MappedRequestObject::class, $result['one']);
        $this->assertSame($params, $result['one']->input);
    }

    /**
     * Build a JSON-RPC request around the supplied params.
     */
    private function makeRequest(array|object $params): JsonRpcRequest
    {
        return new JsonRpcRequest((object)[
            'jsonrpc' => '2.0', 'id' => 'test-id', 'method' => 'test', 'params' => $params,
        ]);
    }

    /**
     * Parse controller attributes before resolving arguments.
     */
    private function resolve(string $method, JsonRpcRequest $request): array
    {
        $route = new Route('test', ParamsTestController::class, $method);
        $parser = new RouteParser($route);
        $parser->fillRoute(new ReflectionMethod(ParamsTestController::class, $method));

        return (new ParamsResolver($request))->resolve($route->getParams(), $request->params);
    }
}
