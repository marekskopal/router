<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\Fixture\Ordering;

use MarekSkopal\Router\Attribute\RouteGet;

class BUserController
{
    #[RouteGet('/users/{id}')]
    public function show(): void
    {
        //empty body
    }

    #[RouteGet('/users/me')]
    public function me(): void
    {
        //empty body
    }

    #[RouteGet('/users/{id}/posts/{postId:\d+}')]
    public function postById(): void
    {
        //empty body
    }

    #[RouteGet('/users/{id}/posts/{slug}')]
    public function postBySlug(): void
    {
        //empty body
    }
}
