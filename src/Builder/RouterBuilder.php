<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Builder;

use FastRoute\BadRouteException;
use FastRoute\DataGenerator\GroupCountBased;
use FastRoute\RouteParser\Std;
use League\Route\Router;
use MarekSkopal\Router\Exception\InvalidRouteException;
use MarekSkopal\Router\Exception\RouteConflictException;
use MarekSkopal\Router\Provider\RouteProvider;
use MarekSkopal\Router\Route\RouteDefinition;
use Psr\SimpleCache\CacheInterface;
use ReflectionMethod;

class RouterBuilder
{
    private const string CacheKeyPrefix = 'marekskopal_router.routes.';

    /** @var list<string> */
    private array $classDirectories = [];

    private ?CacheInterface $cache = null;

    private ?string $cacheKey = null;

    public function build(): Router
    {
        $router = new Router();

        $routes = $this->getCachedRoutes();
        if ($routes === null) {
            $routes = $this->discoverRoutes();
            $this->cache?->set($this->getCacheKey(), array_map(static fn (RouteDefinition $route): array => $route->toArray(), $routes));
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

    /** Overrides the default key, which is derived from the class directories. */
    public function setCacheKey(string $cacheKey): self
    {
        $this->cacheKey = $cacheKey;

        return $this;
    }

    /**
     * Builders scanning different directories must not share one cache entry, so the default key
     * includes a hash of the (resolved) class directories.
     */
    private function getCacheKey(): string
    {
        if ($this->cacheKey !== null) {
            return $this->cacheKey;
        }

        $directories = [];
        foreach ($this->classDirectories as $directory) {
            $resolved = realpath($directory);
            $directories[] = $resolved !== false ? $resolved : $directory;
        }

        return self::CacheKeyPrefix . hash('xxh128', implode("\0", $directories));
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
        $cached = $this->cache?->get($this->getCacheKey());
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

        return $this->removeConflicts($this->orderStaticRoutesFirst($this->removeInheritedDuplicates($routes)));
    }

    /**
     * Expects static routes first. Checks routes the way league/route registers them in FastRoute, so a clash fails here instead of
     * on the first request. Paths are expanded with league/route's pattern shortcuts (`{id:number}`)
     * and parsed by FastRoute, so `/users/{id}` and `/users/{uid}` clash, as does each variant of
     * an optional segment (`/posts[/{id}]`). The very same route found twice (a directory listed twice) is kept once.
     *
     * @param list<RouteDefinition> $routes
     * @return list<RouteDefinition>
     */
    private function removeConflicts(array $routes): array
    {
        $routeParser = new Std();
        $dataGenerator = new GroupCountBased();
        $pathExpander = new class extends Router {
            public function expandPath(string $path): string
            {
                return $this->parseRoutePath($path);
            }
        };

        /** @var array<string,RouteDefinition> $routesByPattern */
        $routesByPattern = [];
        $uniqueRoutes = [];

        foreach ($routes as $route) {
            $variants = $this->parsePath($routeParser, $pathExpander->expandPath('/' . ltrim($route->path, '/')), $route);

            $isDuplicate = false;
            foreach ($variants as $routeData) {
                $pattern = $route->method->value . ' ' . self::getPattern($routeData);
                $existing = $routesByPattern[$pattern] ?? null;

                if ($existing === null) {
                    $routesByPattern[$pattern] = $route;
                    $this->addToDataGenerator($dataGenerator, $routeData, $route);

                    continue;
                }

                if ($existing->handler === $route->handler) {
                    $isDuplicate = true;

                    continue;
                }

                throw new RouteConflictException(sprintf(
                    'Route "%s" of %s conflicts with route "%s" of %s: both match the same requests.',
                    $route->getMatchKey(),
                    $route->handler,
                    $existing->getMatchKey(),
                    $existing->handler,
                ));
            }

            if (!$isDuplicate) {
                $uniqueRoutes[] = $route;
            }
        }

        return $uniqueRoutes;
    }

    /** @return list<array<mixed>> route data of each variant (an optional segment yields several) */
    private function parsePath(Std $routeParser, string $path, RouteDefinition $route): array
    {
        try {
            return array_values($routeParser->parse($path));
        } catch (BadRouteException $exception) {
            throw $this->createInvalidPathException($route, $exception);
        }
    }

    /**
     * Static routes are ordered first and duplicates are rejected before this point, so what FastRoute's
     * data generator still rejects is an invalid path (a repeated placeholder, a capturing group in a regex).
     */

    /** @param array<mixed> $routeData */
    private function addToDataGenerator(GroupCountBased $dataGenerator, array $routeData, RouteDefinition $route): void
    {
        try {
            $dataGenerator->addRoute($route->method->value, $routeData, $route->handler);
        } catch (BadRouteException $exception) {
            throw $this->createInvalidPathException($route, $exception);
        }
    }

    private function createInvalidPathException(RouteDefinition $route, BadRouteException $exception): InvalidRouteException
    {
        return new InvalidRouteException(
            sprintf('Route "%s" of %s has an invalid path: %s', $route->getMatchKey(), $route->handler, $exception->getMessage()),
            previous: $exception,
        );
    }

    /**
     * Joins FastRoute route data (static strings and [name, regex] placeholders) into a pattern that ignores
     * placeholder names, as FastRoute does when it detects duplicates.
     */

    /** @param array<mixed> $routeData */
    private static function getPattern(array $routeData): string
    {
        $pattern = '';

        foreach ($routeData as $part) {
            if (is_string($part)) {
                $pattern .= $part;
            } elseif (is_array($part) && is_string($part[1] ?? null)) {
                $pattern .= '{' . $part[1] . '}';
            }
        }

        return $pattern;
    }

    /**
     * FastRoute rejects a static route registered after a variable route that matches it
     * ("/users/me" after "/users/{id}"), while static routes always win at dispatch anyway.
     * Registering static routes first avoids that error; otherwise the declared order is kept,
     * because it decides which of two overlapping variable routes matches.
     *
     * @param list<RouteDefinition> $routes
     * @return list<RouteDefinition>
     */
    private function orderStaticRoutesFirst(array $routes): array
    {
        $staticRoutes = [];
        $variableRoutes = [];

        foreach ($routes as $route) {
            if (str_contains($route->path, '{')) {
                $variableRoutes[] = $route;
            } else {
                $staticRoutes[] = $route;
            }
        }

        return [...$staticRoutes, ...$variableRoutes];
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
