<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\Inheritance;

use MarekSkopal\Router\Attribute\RouteGet;

#[RouteGet('/concrete')]
class ConcreteController extends AbstractBaseController
{
    public function __invoke(): void
    {
        //empty body
    }
}
