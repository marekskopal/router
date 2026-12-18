<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\RouteProvider;

use MarekSkopal\Router\Attribute\Route;
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Attribute\RouteHead;
use MarekSkopal\Router\Exception\InvalidRouteException;
use MarekSkopal\Router\Provider\ClassRouteProvider;
use MarekSkopal\Router\Route\RouteDefinition;
use MarekSkopal\Router\Tests\Fixture\ForeignAttribute\ForeignAttributeController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\AbstractBaseController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ChildController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ConcreteController;
use MarekSkopal\Router\Tests\Fixture\Inheritance\ParentController;
use MarekSkopal\Router\Tests\Fixture\MissingInvoke\MissingInvokeController;
use MarekSkopal\Router\Tests\Fixture\PrivateMethod\PrivateMethodController;
use MarekSkopal\Router\Tests\Fixture\Repeatable\RepeatableController;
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
#[UsesClass(RouteHead::class)]
#[UsesClass(RouteDefinition::class)]
class ClassRouteProviderTest extends TestCase
{
    /**
     * @param class-string $class
     * @param list<string> $expectedRoutes
     */
    #[TestWith([TestFileOneClass::class, ['GET /test-one-class ' . TestFileOneClass::class . '::__invoke']])]
    #[TestWith([TestFileOneMethod::class, ['GET /action-get ' . TestFileOneMethod::class . '::actionGet']])]
    #[TestWith([
        TestFileTwoMethod::class,
        [
            'GET /action-get-one ' . TestFileTwoMethod::class . '::actionGetOne',
            'GET /action-get-two ' . TestFileTwoMethod::class . '::actionGetTwo',
        ],
    ])]
    #[TestWith([
        TestFileClassAndMethod::class,
        [
            'GET /test-class-and-method ' . TestFileClassAndMethod::class . '::__invoke',
            'GET /action ' . TestFileClassAndMethod::class . '::action',
        ],
    ])]
    public function testGetRoutes(string $class, array $expectedRoutes): void
    {
        self::assertSame($expectedRoutes, $this->describe(new ClassRouteProvider($class)->getRoutes()));
    }

    public function testSubclassIncludesInheritedAndTraitRoutes(): void
    {
        // Duplicates with the declaring class are removed by RouterBuilder, which sees every scanned class.
        self::assertSame(
            ['GET /parent ' . ParentController::class . '::parentAction'],
            $this->describe(new ClassRouteProvider(ParentController::class)->getRoutes()),
        );
        // getMethods() orders trait and inherited methods differently across PHP versions
        self::assertEqualsCanonicalizing(
            [
                'GET /child ' . ChildController::class . '::childAction',
                'GET /trait ' . ChildController::class . '::traitAction',
                'GET /parent ' . ChildController::class . '::parentAction',
            ],
            $this->describe(new ClassRouteProvider(ChildController::class)->getRoutes()),
        );
    }

    public function testAbstractClassYieldsNoRoutesAndSubclassInheritsThem(): void
    {
        self::assertSame([], new ClassRouteProvider(AbstractBaseController::class)->getRoutes());
        self::assertSame(
            [
                'GET /concrete ' . ConcreteController::class . '::__invoke',
                'GET /base ' . ConcreteController::class . '::baseAction',
            ],
            $this->describe(new ClassRouteProvider(ConcreteController::class)->getRoutes()),
        );
    }

    public function testUnrelatedAndUnloadableAttributesAreIgnored(): void
    {
        // Regression: every attribute was instantiated, so an attribute whose class is not installed
        // crashed the scan with 'Attribute class "..." not found'.
        self::assertSame(
            ['GET /foreign ' . ForeignAttributeController::class . '::routed'],
            $this->describe(new ClassRouteProvider(ForeignAttributeController::class)->getRoutes()),
        );
    }

    public function testRepeatedRouteAttributesAllRegister(): void
    {
        // Regression: routes were keyed by handler, so a method could carry only one route.
        self::assertSame(
            [
                'GET /invoke-one ' . RepeatableController::class . '::__invoke',
                'GET /invoke-two ' . RepeatableController::class . '::__invoke',
                'GET /a ' . RepeatableController::class . '::action',
                'GET /b ' . RepeatableController::class . '::action',
                'HEAD /a ' . RepeatableController::class . '::action',
                'POST /a ' . RepeatableController::class . '::action',
                'PUT /a ' . RepeatableController::class . '::action',
            ],
            $this->describe(new ClassRouteProvider(RepeatableController::class)->getRoutes()),
        );
    }

    public function testRouteOnNonPublicMethodThrows(): void
    {
        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage('Route method ' . PrivateMethodController::class . '::action() must be public.');

        new ClassRouteProvider(PrivateMethodController::class)->getRoutes();
    }

    public function testClassRouteWithoutInvokeThrows(): void
    {
        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage(MissingInvokeController::class . ' has a class-level Route attribute but no __invoke() method.');

        new ClassRouteProvider(MissingInvokeController::class)->getRoutes();
    }

    /**
     * @param list<RouteDefinition> $routes
     * @return list<string>
     */
    private function describe(array $routes): array
    {
        return array_map(static fn (RouteDefinition $route): string => $route->getMatchKey() . ' ' . $route->handler, $routes);
    }
}
