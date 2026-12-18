<?php

declare(strict_types=1);

namespace RouterFixture\NotAutoloadable;

use MarekSkopal\Router\Attribute\RouteGet;

#[RouteGet('/unloadable')]
class UnloadableController
{
    public function __invoke(): void
    {
        //empty body
    }
}
