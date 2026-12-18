<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Builder;

use League\Route\Router;
use MarekSkopal\Router\Attribute\Route;
use MarekSkopal\Router\Provider\RouteProvider;
use Psr\SimpleCache\CacheInterface;
use ReflectionMethod;

class RouterBuilder
{
    private const CacheKey = 'routes';

    /** @var list<string> */
    private array $classDirectories = [];

    private ?CacheInterface $cache = null;

    private string $cacheKey = self::CacheKey;

    public function build(): Router
    {
        $router = new Router();

        $routes = $this->getCachedRoutes();
        if ($routes !== null) {
            $this->mapRoutes($router, $routes);

            return $router;
        }

        $allRoutes = [];

        foreach ($this->classDirectories as $classDirectory) {
            foreach ((new RouteProvider($classDirectory))->getRoutes() as $handler => $route) {
                $allRoutes[$handler] = $route;
            }
        }

        $allRoutes = $this->removeInheritedDuplicates($allRoutes);

        $this->mapRoutes($router, $allRoutes);
        $this->cache?->set($this->cacheKey, $allRoutes);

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
     * Returns null on a cache miss and also when the cached value is not a valid route array
     * (corrupted entry, foreign value under the same key), so the routes are rebuilt instead of failing.
     *
     * @return array<string,Route>|null
     */
    private function getCachedRoutes(): ?array
    {
        $cached = $this->cache?->get($this->cacheKey);
        if (!is_array($cached)) {
            return null;
        }

        $routes = [];
        foreach ($cached as $handler => $route) {
            if (!is_string($handler) || !$route instanceof Route) {
                return null;
            }

            $routes[$handler] = $route;
        }

        return $routes;
    }

    /**
     * A subclass inherits the routed methods of its parent. When the parent registers the same route itself,
     * the subclass copy is dropped; registering both made league/route reject the duplicate at dispatch.
     * The subclass keeps the route when the parent is not registered (abstract or outside the scanned directories).
     *
     * @param array<string,Route> $routes
     * @return array<string,Route>
     */
    private function removeInheritedDuplicates(array $routes): array
    {
        foreach ($routes as $handler => $route) {
            [$class, $method] = explode('::', $handler, 2) + [1 => ''];
            if (!method_exists($class, $method)) {
                continue;
            }

            $declaringHandler = (new ReflectionMethod($class, $method))->getDeclaringClass()->getName() . '::' . $method;
            $declaringRoute = $routes[$declaringHandler] ?? null;

            if (
                $declaringHandler !== $handler
                && $declaringRoute !== null
                && $declaringRoute->getMethod() === $route->getMethod()
                && $declaringRoute->getPath() === $route->getPath()
            ) {
                unset($routes[$handler]);
            }
        }

        return $routes;
    }

    /** @param array<string,Route> $routes */
    private function mapRoutes(Router $router, array $routes): void
    {
        foreach ($routes as $classWithMethod => $routeAttribute) {
            $router->map(
                method: $routeAttribute->getMethod()->value,
                path: $routeAttribute->getPath(),
                handler: $classWithMethod,
            );
        }
    }
}
