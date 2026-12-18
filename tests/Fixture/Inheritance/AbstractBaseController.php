<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\Inheritance;

use MarekSkopal\Router\Attribute\RouteGet;

abstract class AbstractBaseController
{
    #[RouteGet('/base')]
    public function baseAction(): void
    {
        //empty body
    }
}
