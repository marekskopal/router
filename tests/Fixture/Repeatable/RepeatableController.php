<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\Repeatable;

use MarekSkopal\Router\Attribute\Route;
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Attribute\RouteHead;
use MarekSkopal\Router\Enum\HttpMethodEnum;

#[RouteGet('/invoke-one')]
#[RouteGet('/invoke-two')]
class RepeatableController
{
    public function __invoke(): void
    {
        //empty body
    }

    #[RouteGet('/a')]
    #[RouteGet('/b')]
    #[RouteHead('/a')]
    #[Route('/a', HttpMethodEnum::POST)]
    #[Route('/a', HttpMethodEnum::PUT)]
    public function action(): void
    {
        //empty body
    }
}
