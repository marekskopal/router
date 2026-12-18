<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\InvalidPath;

use MarekSkopal\Router\Attribute\RouteGet;

class InvalidPathController
{
    #[RouteGet('/users/{id}/{id}')]
    public function first(): void
    {
        //empty body
    }
}
