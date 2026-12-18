<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\PatternConflict;

use MarekSkopal\Router\Attribute\RouteGet;

class PatternConflictController
{
    #[RouteGet('/items/{a:number}')]
    public function first(): void
    {
        //empty body
    }

    #[RouteGet('/items/{b:[0-9]+}')]
    public function second(): void
    {
        //empty body
    }
}
