<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\PrivateMethod;

use MarekSkopal\Router\Attribute\RouteGet;

class PrivateMethodController
{
    public function __construct()
    {
        $this->action();
    }

    #[RouteGet('/private')]
    private function action(): void
    {
        //empty body
    }
}
