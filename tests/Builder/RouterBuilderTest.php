<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Builder;

use League\Route\Route;
use League\Route\Router;
use MarekSkopal\Router\Attribute\Route as RouteAttribute;
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Builder\RouterBuilder;
use MarekSkopal\Router\Provider\ClassRouteProvider;
use MarekSkopal\Router\Provider\RouteProvider;
use MarekSkopal\Router\Scanner\ClassScanner;
use MarekSkopal\Router\Tests\Fixture\External\ExternalBaseController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ChildController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ConcreteController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ParentController;
use MarekSkopal\Router\Tests\Fixture\InheritedFromExternal\ExternalChildController;
use MarekSkopal\Router\Tests\Fixture\MissingInvoke\MissingInvokeController;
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
class RouterBuilderTest extends TestCase
{
    public function testBuildReturnsRouter(): void
    {
        $router = (new RouterBuilder())
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->build();

        self::assertInstanceOf(Router::class, $router);
    }

    public function testBuildRegistersAllRoutes(): void
    {
        $router = (new RouterBuilder())
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->build();

        /** @var Route[] $routes */
        $routes = (new ReflectionClass($router))->getProperty('routes')->getValue($router);
        self::assertIsArray($routes);

        self::assertCount(8, $routes);
    }

    public function testBuildMergesRoutesFromMultipleDirectories(): void
    {
        $testFileDir = __DIR__ . '/../TestFile';

        // Same directory twice: identical class+method keys are merged, so count stays 8
        $router = (new RouterBuilder())
            ->setClassDirectories([$testFileDir, $testFileDir])
            ->build();

        /** @var Route[] $routes */
        $routes = (new ReflectionClass($router))->getProperty('routes')->getValue($router);
        self::assertIsArray($routes);

        self::assertCount(8, $routes);
    }

    public function testBuildRegistersCorrectPaths(): void
    {
        $router = (new RouterBuilder())
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->build();

        /** @var Route[] $routes */
        $routes = (new ReflectionClass($router))->getProperty('routes')->getValue($router);
        self::assertIsArray($routes);

        $pathsByHandler = [];
        foreach ($routes as $route) {
            $handler = (new ReflectionClass($route))->getProperty('handler')->getValue($route);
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
        $cache->expects(self::once())->method('get')->with('routes')->willReturn(null);
        $cache->expects(self::once())
            ->method('set')
            ->with('routes', self::callback(static fn (mixed $routes): bool => is_array($routes) && count($routes) === 8))
            ->willReturn(true);

        $router = (new RouterBuilder())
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
            ->with('routes')
            ->willReturn([TestFileOneClass::class . '::__invoke' => new RouteGet('/cached')]);
        $cache->expects(self::never())->method('set');

        $router = (new RouterBuilder())
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->setCache($cache)
            ->build();

        $routes = $this->getRoutes($router);
        self::assertCount(1, $routes);
        self::assertSame('/cached', $routes[0]->getPath());
    }

    public function testBuildUsesCustomCacheKey(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())->method('get')->with('custom-key')->willReturn(null);
        $cache->expects(self::once())->method('set')->with('custom-key', self::isArray())->willReturn(true);

        (new RouterBuilder())
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->setCache($cache)
            ->setCacheKey('custom-key')
            ->build();
    }

    /** @return array<string, array{mixed}> */
    public static function invalidCacheValues(): array
    {
        return [
            'not an array' => ['corrupted'],
            'false from cache backend' => [false],
            'list instead of handler map' => [[new RouteGet('/cached')]],
            'non-route value' => [[TestFileOneClass::class . '::__invoke' => '/cached']],
            'incomplete class' => [[TestFileOneClass::class . '::__invoke' => unserialize('O:12:"Missing\\Route":0:{}')]],
        ];
    }

    #[DataProvider('invalidCacheValues')]
    public function testInvalidCachedValueIsRebuiltInsteadOfFailing(mixed $cachedValue): void
    {
        // Regression: the cached value was trusted blindly, so anything but an array of Route objects
        // ended in a fatal error.
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())->method('get')->willReturn($cachedValue);
        $cache->expects(self::once())
            ->method('set')
            ->with('routes', self::callback(static fn (mixed $routes): bool => is_array($routes) && count($routes) === 8))
            ->willReturn(true);

        $router = (new RouterBuilder())
            ->setClassDirectories([__DIR__ . '/../TestFile'])
            ->setCache($cache)
            ->build();

        self::assertCount(8, $this->getRoutes($router));
    }

    public function testInheritedRoutesAreRegisteredOnce(): void
    {
        // Regression: inherited routes were registered under the parent and again under every subclass,
        // which made league/route reject the duplicate ("Cannot register two routes matching") at dispatch.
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

    public function testClassRouteWithoutInvokeDoesNotBreakTheBuild(): void
    {
        self::assertSame(
            ['/missing-invoke' => MissingInvokeController::class . '::__invoke'],
            $this->getHandlersByPath([__DIR__ . '/../Fixture/MissingInvoke']),
        );
    }

    /**
     * @param list<string> $classDirectories
     * @return array<string,string>
     */
    private function getHandlersByPath(array $classDirectories): array
    {
        $router = (new RouterBuilder())->setClassDirectories($classDirectories)->build();

        $handlersByPath = [];
        foreach ($this->getRoutes($router) as $route) {
            $handler = (new ReflectionClass($route))->getProperty('handler')->getValue($route);
            self::assertIsString($handler);
            $handlersByPath[$route->getPath()] = $handler;
        }

        ksort($handlersByPath);

        return $handlersByPath;
    }

    /** @return list<Route> */
    private function getRoutes(Router $router): array
    {
        /** @var list<Route> $routes */
        $routes = (new ReflectionClass($router))->getProperty('routes')->getValue($router);

        return $routes;
    }
}
