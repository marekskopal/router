<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Provider;

use MarekSkopal\Router\Attribute\Route;
use MarekSkopal\Router\Exception\InvalidRouteException;
use MarekSkopal\Router\Route\RouteDefinition;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;

/** @internal Not part of the public API; use RouterBuilder. May change in any release. */
final class ClassRouteProvider
{
    /** @var ReflectionClass<object> */
    private readonly ReflectionClass $reflectionClass;

    /** @param class-string $className */
    public function __construct(private readonly string $className)
    {
        $this->reflectionClass = new ReflectionClass($this->className);
    }

    /**
     * Abstract classes yield no routes: their routed methods are registered through their concrete subclasses.
     *
     * @return list<RouteDefinition>
     */
    public function getRoutes(): array
    {
        if (!$this->reflectionClass->isInstantiable()) {
            return [];
        }

        return [...$this->getClassRoutes(), ...$this->getMethodRoutes()];
    }

    /** @return list<RouteDefinition> */
    private function getClassRoutes(): array
    {
        $routes = [];

        foreach ($this->getRouteAttributes($this->reflectionClass) as $route) {
            $routes[] = new RouteDefinition($this->className . '::__invoke', $route->getMethod(), $route->getPath());
        }

        if ($routes !== [] && !$this->reflectionClass->hasMethod('__invoke')) {
            throw new InvalidRouteException(sprintf(
                'Class %s has a class-level Route attribute but no __invoke() method.',
                $this->className,
            ));
        }

        return $routes;
    }

    /** @return list<RouteDefinition> */
    private function getMethodRoutes(): array
    {
        $routes = [];

        foreach ($this->reflectionClass->getMethods() as $method) {
            $handler = $this->className . '::' . $method->getName();

            foreach ($this->getRouteAttributes($method) as $route) {
                if (!$method->isPublic()) {
                    throw new InvalidRouteException(sprintf('Route method %s() must be public.', $handler));
                }

                $routes[] = new RouteDefinition($handler, $route->getMethod(), $route->getPath());
            }
        }

        return $routes;
    }

    /**
     * Only Route attributes (and subclasses) are instantiated, so unrelated or unloadable attributes are ignored.
     *
     * @param ReflectionClass<object>|ReflectionMethod $reflection
     * @return list<Route>
     */
    private function getRouteAttributes(ReflectionClass|ReflectionMethod $reflection): array
    {
        return array_map(
            static fn (ReflectionAttribute $attribute): Route => $attribute->newInstance(),
            $reflection->getAttributes(Route::class, ReflectionAttribute::IS_INSTANCEOF),
        );
    }
}
