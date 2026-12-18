<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Attribute;

use MarekSkopal\Router\Attribute\Route;
use MarekSkopal\Router\Attribute\RouteDelete;
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Attribute\RouteHead;
use MarekSkopal\Router\Attribute\RouteOptions;
use MarekSkopal\Router\Attribute\RoutePatch;
use MarekSkopal\Router\Attribute\RoutePost;
use MarekSkopal\Router\Attribute\RoutePut;
use MarekSkopal\Router\Enum\HttpMethodEnum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Route::class)]
#[CoversClass(RouteGet::class)]
#[CoversClass(RoutePost::class)]
#[CoversClass(RoutePut::class)]
#[CoversClass(RouteDelete::class)]
#[CoversClass(RoutePatch::class)]
#[CoversClass(RouteHead::class)]
#[CoversClass(RouteOptions::class)]
class RouteTest extends TestCase
{
    public function testRouteDefaultsToGet(): void
    {
        $route = new Route('/path');

        self::assertSame('/path', $route->getPath());
        self::assertSame(HttpMethodEnum::GET, $route->getMethod());
    }

    public function testRouteWithExplicitMethod(): void
    {
        $route = new Route('/path', HttpMethodEnum::PATCH);

        self::assertSame('/path', $route->getPath());
        self::assertSame(HttpMethodEnum::PATCH, $route->getMethod());
    }

    public function testConvenienceAttributes(): void
    {
        $expected = [
            [new RouteGet('/get'), '/get', HttpMethodEnum::GET],
            [new RoutePost('/post'), '/post', HttpMethodEnum::POST],
            [new RoutePut('/put'), '/put', HttpMethodEnum::PUT],
            [new RouteDelete('/delete'), '/delete', HttpMethodEnum::DELETE],
            [new RoutePatch('/patch'), '/patch', HttpMethodEnum::PATCH],
            [new RouteHead('/head'), '/head', HttpMethodEnum::HEAD],
            [new RouteOptions('/options'), '/options', HttpMethodEnum::OPTIONS],
        ];

        foreach ($expected as [$route, $path, $method]) {
            self::assertSame($path, $route->getPath());
            self::assertSame($method, $route->getMethod());
        }
    }
}
