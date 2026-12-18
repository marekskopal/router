<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Attribute;

use Attribute;
use MarekSkopal\Router\Enum\HttpMethodEnum;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class RouteDelete extends Route
{
    public function __construct(string $path)
    {
        parent::__construct($path, HttpMethodEnum::DELETE);
    }
}
