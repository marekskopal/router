<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Builder;

use League\Route\Route;
use League\Route\Router;
use MarekSkopal\Router\Attribute\Route as RouteAttribute;
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Builder\RouterBuilder;
use MarekSkopal\Router\Exception\InvalidRouteException;
use MarekSkopal\Router\Exception\RouteConflictException;
use MarekSkopal\Router\Provider\ClassRouteProvider;
use MarekSkopal\Router\Provider\RouteProvider;
use MarekSkopal\Router\Route\RouteDefinition;
use MarekSkopal\Router\Scanner\ClassScanner;
use MarekSkopal\Router\Tests\Fixture\External\ExternalBaseController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ChildController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ConcreteController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ParentController;
use MarekSkopal\Router\Tests\Fixture\InheritedFromExternal\ExternalChildController;
use MarekSkopal\Router\Tests\TestFile\TestFileClassAndMethod;
use MarekSkopal\Router\Tests\TestFile\TestFileOneClass;
use MarekSkopal\Router\Tests\TestFile\TestFileOneMethod;
use MarekSkopal\Router\Tests\TestFile\TestFileTwoMethod;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;

#[CoversClass(RouterBuilder::class)]
#[UsesClass(RouteProvider::class)]
#[UsesClass(ClassRouteProvider::class)]
#[UsesClass(ClassScanner::class)]
#[UsesClass(RouteAttribute::class)]
#[UsesClass(RouteGet::class)]
#[UsesClass(RouteDefinition::class)]
class RouterBuilderTest extends TestCase
{
    private const string DefaultCacheKeyPattern = '/^marekskopal_router\.routes\.[0-9a-f]{32}$/';

    public function testBuildReturnsRouter(): void
    {
        $router = new RouterBuilder()
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->build();

        self::assertInstanceOf(Router::class, $router);
    }

    public function testBuildRegistersAllRoutes(): void
    {
        $router = new RouterBuilder()
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->build();

        /** @var Route[] $routes */
        $routes = new ReflectionClass($router)->getProperty('routes')->getValue($router);
        self::assertIsArray($routes);

        self::assertCount(8, $routes);
    }

    public function testBuildMergesRoutesFromMultipleDirectories(): void
    {
        $testFileDir = __DIR__ . '/../TestFile';

        // Same directory twice: identical class+method keys are merged, so count stays 8
        $router = new RouterBuilder()
            ->setClassDirectories([$testFileDir, $testFileDir])
            ->build();

        /** @var Route[] $routes */
        $routes = new ReflectionClass($router)->getProperty('routes')->getValue($router);
        self::assertIsArray($routes);

        self::assertCount(8, $routes);
    }

    public function testBuildRegistersCorrectPaths(): void
    {
        $router = new RouterBuilder()
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->build();

        /** @var Route[] $routes */
        $routes = new ReflectionClass($router)->getProperty('routes')->getValue($router);
        self::assertIsArray($routes);

        $pathsByHandler = [];
        foreach ($routes as $route) {
            $handler = new ReflectionClass($route)->getProperty('handler')->getValue($route);
            self::assertIsString($handler);
            $pathsByHandler[$handler] = $route->getPath();
        }

        self::assertSame('/test-one-class', $pathsByHandler[TestFileOneClass::class . '::__invoke']);
        self::assertSame('/action-get', $pathsByHandler[TestFileOneMethod::class . '::actionGet']);
        self::assertSame('/action-get-one', $pathsByHandler[TestFileTwoMethod::class . '::actionGetOne']);
        self::assertSame('/action-get-two', $pathsByHandler[TestFileTwoMethod::class . '::actionGetTwo']);
        self::assertSame('/test-class-and-method', $pathsByHandler[TestFileClassAndMethod::class . '::__invoke']);
        self::assertSame('/action', $pathsByHandler[TestFileClassAndMethod::class . '::action']);
    }

    public function testBuildStoresDiscoveredRoutesInCache(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())->method('get')->with(self::matchesRegularExpression(self::DefaultCacheKeyPattern))->willReturn(null);
        $cache->expects(self::once())
            ->method('set')
            ->with(
                self::matchesRegularExpression(self::DefaultCacheKeyPattern),
                self::callback(fn (mixed $routes): bool => $this->isScalarRouteList($routes, 8)),
            )
            ->willReturn(true);

        $router = new RouterBuilder()
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->setCache($cache)
            ->build();

        self::assertCount(8, $this->getRoutes($router));
    }

    public function testBuildUsesCachedRoutesWithoutScanning(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())
            ->method('get')
            ->with(self::matchesRegularExpression(self::DefaultCacheKeyPattern))
            ->willReturn([['handler' => TestFileOneClass::class . '::__invoke', 'method' => 'GET', 'path' => '/cached']]);
        $cache->expects(self::never())->method('set');

        $router = new RouterBuilder()
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->setCache($cache)
            ->build();

        $routes = $this->getRoutes($router);
        self::assertCount(1, $routes);
        self::assertSame('/cached', $routes[0]->getPath());
    }

    public function testDefaultCacheKeyDependsOnClassDirectories(): void
    {
        $testFileDir = __DIR__ . '/../TestFile';
        $inheritanceDir = __DIR__ . '/../Fixture/Inheritance';

        $testFileKey = $this->getDefaultCacheKey([$testFileDir]);

        self::assertMatchesRegularExpression(self::DefaultCacheKeyPattern, $testFileKey);
        // Same directory spelled differently resolves to the same entry
        self::assertSame($testFileKey, $this->getDefaultCacheKey([__DIR__ . '/../../tests/TestFile']));
        self::assertNotSame($testFileKey, $this->getDefaultCacheKey([$inheritanceDir]));
        self::assertNotSame($testFileKey, $this->getDefaultCacheKey([$testFileDir, $inheritanceDir]));
    }

    public function testStaticRoutesAreRegisteredFirstAndDeclaredOrderIsKept(): void
    {
        $router = new RouterBuilder()->setClassDirectories([__DIR__ . '/../Fixture/Ordering'])->build();

        self::assertSame(
            ['/users/me', '/status/{code}', '/users/{id}', '/users/{id}/posts/{postId:\d+}', '/users/{id}/posts/{slug}'],
            array_map(static fn (Route $route): string => $route->getPath(), $this->getRoutes($router)),
        );
    }

    public function testBuildUsesCustomCacheKey(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())->method('get')->with('custom-key')->willReturn(null);
        $cache->expects(self::once())->method('set')->with('custom-key', self::isArray())->willReturn(true);

        new RouterBuilder()
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->setCache($cache)
            ->setCacheKey('custom-key')
            ->build();
    }

    /** @return array<string, array{mixed}> */
    public static function invalidCacheValues(): array
    {
        return [
            'legacy format with Route objects' => [[TestFileOneClass::class . '::__invoke' => new RouteGet('/cached')]],
            'not an array' => ['corrupted'],
            'false from cache backend' => [false],
            'list with non-array item' => [['oops']],
            'missing path' => [[['handler' => 'A::b', 'method' => 'GET']]],
            'non-string handler' => [[['handler' => 1, 'method' => 'GET', 'path' => '/x']]],
            'unknown method' => [[['handler' => 'A::b', 'method' => 'TRACE', 'path' => '/x']]],
            'incomplete class' => [[unserialize('O:12:"Missing\\Item":0:{}')]],
        ];
    }

    #[DataProvider('invalidCacheValues')]
    public function testInvalidCachedValueIsRebuiltInsteadOfFailing(mixed $cachedValue): void
    {
        // Regression: the cached value was trusted blindly, so anything but the expected
        // array of Route objects ended in a fatal error.
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())->method('get')->willReturn($cachedValue);
        $cache->expects(self::once())
            ->method('set')
            ->with(
                self::matchesRegularExpression(self::DefaultCacheKeyPattern),
                self::callback(fn (mixed $routes): bool => $this->isScalarRouteList($routes, 8)),
            )
            ->willReturn(true);

        $router = new RouterBuilder()
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->setCache($cache)
            ->build();

        self::assertCount(8, $this->getRoutes($router));
    }

    public function testEmptyCachedRouteListIsUsed(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())->method('get')->willReturn([]);
        $cache->expects(self::never())->method('set');

        $router = new RouterBuilder()
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->setCache($cache)
            ->build();

        self::assertSame([], $this->getRoutes($router));
    }

    public function testConflictingRoutesThrow(): void
    {
        // The fixtures register "/same" and "same", which league/route both normalizes to "/same".
        $this->expectException(RouteConflictException::class);
        $this->expectExceptionMessage(
            'Route "GET /same" of MarekSkopal\\Router\\Tests\\Fixture\\Conflict\\SecondController::action conflicts with route "GET /same" of MarekSkopal\\Router\\Tests\\Fixture\\Conflict\\FirstController::action',
        );

        new RouterBuilder()
            ->setClassDirectories([__DIR__ . '/../Fixture/Conflict'])
            ->build();
    }

    /** @return array<string, array{string, string}> */
    public static function equivalentRouteDirectories(): array
    {
        return [
            'placeholder names differ' => ['ParamConflict', 'Route "GET /users/{uid}" of'],
            'league/route pattern shortcut' => ['PatternConflict', 'Route "GET /items/{b:[0-9]+}" of'],
            'optional segment variant' => ['OptionalConflict', 'Route "GET /posts[/{id}]" of'],
        ];
    }

    #[DataProvider('equivalentRouteDirectories')]
    public function testRoutesMatchingTheSameRequestsThrow(string $directory, string $expectedMessage): void
    {
        // Regression: only identical path strings were detected; FastRoute rejected the rest on the first request.
        $this->expectException(RouteConflictException::class);
        $this->expectExceptionMessage($expectedMessage);

        new RouterBuilder()->setClassDirectories([__DIR__ . '/../Fixture/' . $directory])->build();
    }

    /** @return array<string, array{string, string}> */
    public static function invalidPathDirectories(): array
    {
        return [
            'repeated placeholder' => [
                'InvalidPath',
                'Route "GET /users/{id}/{id}" of MarekSkopal\\Router\\Tests\\Fixture\\InvalidPath\\InvalidPathController::first has an invalid path: Cannot use the same placeholder "id" twice',
            ],
            'unbalanced optional segment' => [
                'UnbalancedPath',
                'Route "GET /posts[/{id}" of MarekSkopal\\Router\\Tests\\Fixture\\UnbalancedPath\\UnbalancedPathController::first has an invalid path: Number of opening \'[\' and closing \']\' does not match',
            ],
        ];
    }

    #[DataProvider('invalidPathDirectories')]
    public function testInvalidRoutePathThrows(string $directory, string $expectedMessage): void
    {
        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage($expectedMessage);

        new RouterBuilder()->setClassDirectories([__DIR__ . '/../Fixture/' . $directory])->build();
    }

    public function testInheritedRoutesAreRegisteredOnce(): void
    {
        self::assertSame([
            '/base' => ConcreteController::class . '::baseAction',
            '/child' => ChildController::class . '::childAction',
            '/concrete' => ConcreteController::class . '::__invoke',
            '/parent' => ParentController::class . '::parentAction',
            '/trait' => ChildController::class . '::traitAction',
        ], $this->getHandlersByPath([__DIR__ . '/../Fixture/Inheritance']));
    }

    public function testInheritedRouteIsKeptWhenParentIsNotScanned(): void
    {
        self::assertSame(
            ['/external' => ExternalChildController::class . '::externalAction'],
            $this->getHandlersByPath([__DIR__ . '/../Fixture/InheritedFromExternal']),
        );
        self::assertSame(
            ['/external' => ExternalBaseController::class . '::externalAction'],
            $this->getHandlersByPath([__DIR__ . '/../Fixture/InheritedFromExternal', __DIR__ . '/../Fixture/External']),
        );
    }

    /**
     * @param list<string> $classDirectories
     * @return array<string,string>
     */
    private function getHandlersByPath(array $classDirectories): array
    {
        $router = new RouterBuilder()->setClassDirectories($classDirectories)->build();

        $handlersByPath = [];
        foreach ($this->getRoutes($router) as $route) {
            $handler = new ReflectionClass($route)->getProperty('handler')->getValue($route);
            self::assertIsString($handler);
            $handlersByPath[$route->getPath()] = $handler;
        }

        ksort($handlersByPath);

        return $handlersByPath;
    }

    private function isScalarRouteList(mixed $routes, int $expectedCount): bool
    {
        return is_array($routes)
            && array_is_list($routes)
            && count($routes) === $expectedCount
            && array_all(
                $routes,
                static fn (mixed $route): bool => is_array($route) && array_all(
                    $route,
                    static fn (mixed $value): bool => is_string($value),
                ),
            );
    }

    /** @param list<string> $classDirectories */
    private function getDefaultCacheKey(array $classDirectories): string
    {
        $key = null;
        $cache = self::createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(static function (string $cacheKey) use (&$key): array {
            $key = $cacheKey;

            return [];
        });

        new RouterBuilder()->setClassDirectories($classDirectories)->setCache($cache)->build();

        self::assertIsString($key);

        return $key;
    }

    /** @return list<Route> */
    private function getRoutes(Router $router): array
    {
        /** @var list<Route> $routes */
        $routes = new ReflectionClass($router)->getProperty('routes')->getValue($router);

        return $routes;
    }
}
