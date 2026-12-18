<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\Inheritance;

use MarekSkopal\Router\Attribute\RouteGet;

class ParentController
{
    #[RouteGet('/parent')]
    public function parentAction(): void
    {
        //empty body
    }
}
