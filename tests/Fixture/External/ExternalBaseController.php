<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\External;

use MarekSkopal\Router\Attribute\RouteGet;

/** Stands for a base controller living outside the scanned directories (e.g. in another package). */
class ExternalBaseController
{
    #[RouteGet('/external')]
    public function externalAction(): void
    {
        //empty body
    }
}
