<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\Inheritance;

use MarekSkopal\Router\Attribute\RouteGet;

class ChildController extends ParentController
{
    use RouteTrait;

    #[RouteGet('/child')]
    public function childAction(): void
    {
        //empty body
    }
}
