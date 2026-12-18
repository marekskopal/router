<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Builder;

use League\Route\Router;
use MarekSkopal\Router\Exception\RouteConflictException;
use MarekSkopal\Router\Provider\RouteProvider;
use MarekSkopal\Router\Route\RouteDefinition;
use Psr\SimpleCache\CacheInterface;
use ReflectionMethod;

class RouterBuilder
{
    private const string CacheKey = 'marekskopal_router.routes';

    /** @var list<string> */
    private array $classDirectories = [];

    private ?CacheInterface $cache = null;

    private string $cacheKey = self::CacheKey;

    public function build(): Router
    {
        $router = new Router();

        $routes = $this->getCachedRoutes();
        if ($routes === null) {
            $routes = $this->discoverRoutes();
            $this->cache?->set($this->cacheKey, array_map(static fn (RouteDefinition $route): array => $route->toArray(), $routes));
        }

        foreach ($routes as $route) {
            $router->map(method: $route->method->value, path: $route->path, handler: $route->handler);
        }

        return $router;
    }

    /** @param list<string> $classDirectories */
    public function setClassDirectories(array $classDirectories): self
    {
        $this->classDirectories = $classDirectories;

        return $this;
    }

    public function setCache(?CacheInterface $cache): self
    {
        $this->cache = $cache;

        return $this;
    }

    public function setCacheKey(string $cacheKey): self
    {
        $this->cacheKey = $cacheKey;

        return $this;
    }

    /**
     * Returns null on a cache miss and also when the cached value is not a valid route list
     * (corrupted entry, foreign value under the same key, or a format written by an older version),
     * so the routes are rebuilt instead of failing.
     *
     * @return list<RouteDefinition>|null
     */
    private function getCachedRoutes(): ?array
    {
        $cached = $this->cache?->get($this->cacheKey);
        if (!is_array($cached) || !array_is_list($cached)) {
            return null;
        }

        $routes = [];
        foreach ($cached as $item) {
            $route = RouteDefinition::fromArray($item);
            if ($route === null) {
                return null;
            }

            $routes[] = $route;
        }

        return $routes;
    }

    /** @return list<RouteDefinition> */
    private function discoverRoutes(): array
    {
        $routes = [];
        foreach ($this->classDirectories as $classDirectory) {
            foreach (new RouteProvider($classDirectory)->getRoutes() as $route) {
                $routes[] = $route;
            }
        }

        /** @var array<string,RouteDefinition> $routesByMatchKey */
        $routesByMatchKey = [];

        foreach ($this->removeInheritedDuplicates($routes) as $route) {
            $matchKey = $route->getMatchKey();
            $existing = $routesByMatchKey[$matchKey] ?? null;

            if ($existing === null) {
                $routesByMatchKey[$matchKey] = $route;

                continue;
            }

            // The same directory listed twice yields the very same route: keep one
            if ($existing->handler === $route->handler) {
                continue;
            }

            throw new RouteConflictException(sprintf(
                'Route "%s" is registered by both %s and %s.',
                $matchKey,
                $existing->handler,
                $route->handler,
            ));
        }

        return array_values($routesByMatchKey);
    }

    /**
     * A subclass inherits the routed methods of its parent. When the parent registers the same route itself,
     * the subclass copy is dropped. The subclass keeps the route when the parent is not registered
     * (abstract or outside the scanned directories).
     *
     * @param list<RouteDefinition> $routes
     * @return list<RouteDefinition>
     */
    private function removeInheritedDuplicates(array $routes): array
    {
        $registered = [];
        foreach ($routes as $route) {
            $registered[$route->handler . ' ' . $route->getMatchKey()] = true;
        }

        return array_values(array_filter($routes, static function (RouteDefinition $route) use ($registered): bool {
            [$class, $method] = explode('::', $route->handler, 2) + [1 => ''];
            $declaringClass = new ReflectionMethod($class, $method)->getDeclaringClass()->getName();

            return $declaringClass === $class || !isset($registered[$declaringClass . '::' . $method . ' ' . $route->getMatchKey()]);
        }));
    }
}
