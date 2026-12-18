<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Exception;

use LogicException;

/** Two different handlers are registered for the same HTTP method and path. */
class RouteConflictException extends LogicException
{
}
