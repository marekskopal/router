<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\RouteProvider;

use MarekSkopal\Router\Attribute\Route;
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Provider\ClassRouteProvider;
use MarekSkopal\Router\Tests\Fixture\ForeignAttribute\ForeignAttributeController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\AbstractBaseController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ChildController;
use MarekSkopal\Router\Tests\TestFile\TestFileClassAndMethod;
use MarekSkopal\Router\Tests\TestFile\TestFileOneClass;
use MarekSkopal\Router\Tests\TestFile\TestFileOneMethod;
use MarekSkopal\Router\Tests\TestFile\TestFileTwoMethod;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ClassRouteProvider::class)]
#[UsesClass(Route::class)]
#[UsesClass(RouteGet::class)]
class ClassRouteProviderTest extends TestCase
{
    /**
     * @param class-string $class
     * @param list<string> $expectedClassAndMethods
     */
    #[TestWith([TestFileOneClass::class, 1, [TestFileOneClass::class . '::__invoke']])]
    #[TestWith([TestFileOneMethod::class, 1, [TestFileOneMethod::class . '::actionGet']])]
    #[TestWith([TestFileTwoMethod::class, 2, [TestFileTwoMethod::class . '::actionGetOne', TestFileTwoMethod::class . '::actionGetTwo']])]
    #[TestWith([
        TestFileClassAndMethod::class,
        2,
        [
            TestFileClassAndMethod::class . '::__invoke',
            TestFileClassAndMethod::class . '::action',
        ],
    ])]
    #[TestWith([
        ChildController::class,
        3,
        [
            ChildController::class . '::childAction',
            ChildController::class . '::traitAction',
            ChildController::class . '::parentAction',
        ],
    ])]
    public function testGetRoutes(string $class, int $expectedCount, array $expectedClassAndMethods): void
    {
        $routeProvider = new ClassRouteProvider($class);
        $routes = $routeProvider->getRoutes();

        $this->assertCount($expectedCount, $routes);
        foreach ($expectedClassAndMethods as $expectedClassAndMethod) {
            $this->assertArrayHasKey($expectedClassAndMethod, $routes);
        }
    }

    public function testAbstractClassYieldsNoRoutes(): void
    {
        // Its routed methods are registered through concrete subclasses instead of as an uninstantiable handler.
        self::assertSame([], (new ClassRouteProvider(AbstractBaseController::class))->getRoutes());
    }

    public function testUnrelatedAndUnloadableAttributesAreIgnored(): void
    {
        // Regression: every attribute was instantiated, so an attribute whose class is not installed
        // crashed the scan with 'Attribute class "..." not found'.
        $routes = (new ClassRouteProvider(ForeignAttributeController::class))->getRoutes();

        self::assertSame([ForeignAttributeController::class . '::routed'], array_keys($routes));
        self::assertSame('/foreign', $routes[ForeignAttributeController::class . '::routed']->getPath());
    }
}
