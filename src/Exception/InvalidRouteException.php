<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Exception;

use LogicException;

/** A Route attribute is placed where it cannot produce a working handler. */
class InvalidRouteException extends LogicException
{
}
