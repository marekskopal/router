<?php

declare(strict_types=1);

namespace ScannerFixture;

use MarekSkopal\Router\Attribute\RouteGet;

#[RouteGet('/single-segment-namespace')]
class SingleSegmentNamespace
{
    public function __invoke(): void
    {
        //empty body
    }
}
