<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Route;

use MarekSkopal\Router\Enum\HttpMethodEnum;
use MarekSkopal\Router\Route\RouteDefinition;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(RouteDefinition::class)]
class RouteDefinitionTest extends TestCase
{
    public function testRoundTripsThroughArray(): void
    {
        $route = new RouteDefinition('A::b', HttpMethodEnum::PATCH, '/x');

        self::assertSame(['handler' => 'A::b', 'method' => 'PATCH', 'path' => '/x'], $route->toArray());
        self::assertEquals($route, RouteDefinition::fromArray($route->toArray()));
    }

    /** @return array<string, array{mixed}> */
    public static function invalidArrays(): array
    {
        return [
            'not an array' => ['A::b'],
            'missing handler' => [['method' => 'GET', 'path' => '/x']],
            'missing method' => [['handler' => 'A::b', 'path' => '/x']],
            'missing path' => [['handler' => 'A::b', 'method' => 'GET']],
            'non-string path' => [['handler' => 'A::b', 'method' => 'GET', 'path' => 1]],
            'unknown method' => [['handler' => 'A::b', 'method' => 'TRACE', 'path' => '/x']],
        ];
    }

    #[DataProvider('invalidArrays')]
    public function testFromArrayRejectsInvalidData(mixed $data): void
    {
        self::assertNull(RouteDefinition::fromArray($data));
    }

    #[TestWith(['/users', 'GET /users'])]
    #[TestWith(['users', 'GET /users'])]
    #[TestWith(['//users', 'GET /users'])]
    public function testMatchKeyNormalizesLeadingSlashLikeLeagueRoute(string $path, string $expected): void
    {
        self::assertSame($expected, (new RouteDefinition('A::b', HttpMethodEnum::GET, $path))->getMatchKey());
    }
}
