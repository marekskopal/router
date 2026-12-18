<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\Ordering;

use MarekSkopal\Router\Attribute\RouteGet;

#[RouteGet('/status/{code}')]
class AStatusController
{
    public function __invoke(): void
    {
        //empty body
    }
}
