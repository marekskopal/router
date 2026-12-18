<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\UnbalancedPath;

use MarekSkopal\Router\Attribute\RouteGet;

class UnbalancedPathController
{
    #[RouteGet('/posts[/{id}')]
    public function first(): void
    {
        //empty body
    }
}
