<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\ForeignAttribute;

use MarekSkopal\Router\Attribute\RouteGet;
use Some\Missing\ClassAttribute;
use Some\Missing\MethodAttribute;

#[ClassAttribute]
class ForeignAttributeController
{
    #[MethodAttribute]
    public function notRouted(): void
    {
        //empty body
    }

    #[MethodAttribute]
    #[RouteGet('/foreign')]
    public function routed(): void
    {
        //empty body
    }
}
