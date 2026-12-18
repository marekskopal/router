<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\Conflict;

use MarekSkopal\Router\Attribute\RouteGet;

class SecondController
{
    #[RouteGet('same')]
    public function action(): void
    {
        //empty body
    }
}
