<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\ParamConflict;

use MarekSkopal\Router\Attribute\RouteGet;

class ParamConflictController
{
    #[RouteGet('/users/{id}')]
    public function first(): void
    {
        //empty body
    }

    #[RouteGet('/users/{uid}')]
    public function second(): void
    {
        //empty body
    }
}
