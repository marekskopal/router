<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\OptionalConflict;

use MarekSkopal\Router\Attribute\RouteGet;

class OptionalConflictController
{
    #[RouteGet('/posts[/{id}]')]
    public function first(): void
    {
        //empty body
    }

    #[RouteGet('/posts')]
    public function second(): void
    {
        //empty body
    }
}
