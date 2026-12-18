<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\Inheritance;

use MarekSkopal\Router\Attribute\RouteGet;

trait RouteTrait
{
    #[RouteGet('/trait')]
    public function traitAction(): void
    {
        //empty body
    }
}
