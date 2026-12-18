<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\RouteProvider;

use MarekSkopal\Router\Attribute\Route;
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Exception\InvalidRouteException;
use MarekSkopal\Router\Provider\ClassRouteProvider;
use MarekSkopal\Router\Provider\RouteProvider;
use MarekSkopal\Router\Route\RouteDefinition;
use MarekSkopal\Router\Scanner\ClassScanner;
use MarekSkopal\Router\Tests\TestFile\TestFileClassAndMethod;
use MarekSkopal\Router\Tests\TestFile\TestFileOneClass;
use MarekSkopal\Router\Tests\TestFile\TestFileOneMethod;
use MarekSkopal\Router\Tests\TestFile\TestFileThreeClass;
use MarekSkopal\Router\Tests\TestFile\TestFileTwoClass;
use MarekSkopal\Router\Tests\TestFile\TestFileTwoMethod;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RouteProvider::class)]
#[UsesClass(ClassRouteProvider::class)]
#[UsesClass(ClassScanner::class)]
#[UsesClass(Route::class)]
#[UsesClass(RouteGet::class)]
#[UsesClass(RouteDefinition::class)]
class RouteProviderTest extends TestCase
{
    public function testGetRoutes(): void
    {
        $handlers = array_map(
            static fn (RouteDefinition $route): string => $route->handler,
            (new RouteProvider(__DIR__ . '/../TestFile'))->getRoutes(),
        );

        $this->assertCount(8, $handlers);
        $this->assertContains(TestFileOneClass::class . '::__invoke', $handlers);
        $this->assertContains(TestFileTwoClass::class . '::__invoke', $handlers);
        $this->assertContains(TestFileThreeClass::class . '::__invoke', $handlers);
        $this->assertContains(TestFileOneMethod::class . '::actionGet', $handlers);
        $this->assertContains(TestFileTwoMethod::class . '::actionGetOne', $handlers);
        $this->assertContains(TestFileTwoMethod::class . '::actionGetTwo', $handlers);
        $this->assertContains(TestFileClassAndMethod::class . '::__invoke', $handlers);
        $this->assertContains(TestFileClassAndMethod::class . '::action', $handlers);
    }

    public function testUnloadableClassThrowsDescriptiveException(): void
    {
        $this->expectException(InvalidRouteException::class);
        $this->expectExceptionMessage('Class RouterFixture\NotAutoloadable\UnloadableController found in');

        (new RouteProvider(__DIR__ . '/../Fixture/Unloadable'))->getRoutes();
    }
}
