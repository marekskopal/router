<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Provider;

use MarekSkopal\Router\Attribute\Route;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;

/** @template T of object */
class ClassRouteProvider
{
    /** @var ReflectionClass<T> */
    private readonly ReflectionClass $reflectionClass;

    /** @param class-string<T> $className */
    public function __construct(private readonly string $className)
    {
        $this->reflectionClass = new ReflectionClass($this->className);
    }

    /**
     * Abstract classes yield no routes: their routed methods are registered through their concrete subclasses.
     *
     * @return array<string,Route>
     */
    public function getRoutes(): array
    {
        if (!$this->reflectionClass->isInstantiable()) {
            return [];
        }

        $routes = $this->getClassRoutes();

        foreach ($this->getMethodRoutes() as $handler => $route) {
            $routes[$handler] = $route;
        }

        return $routes;
    }

    /** @return array<string,Route> */
    private function getClassRoutes(): array
    {
        $routes = [];

        foreach ($this->getRouteAttributes($this->reflectionClass) as $route) {
            $routes[$this->className . '::__invoke'] = $route;
        }

        return $routes;
    }

    /** @return array<string,Route> */
    private function getMethodRoutes(): array
    {
        $routes = [];

        foreach ($this->reflectionClass->getMethods() as $method) {
            foreach ($this->getRouteAttributes($method) as $route) {
                $routes[$this->className . '::' . $method->getName()] = $route;
            }
        }

        return $routes;
    }

    /**
     * Only Route attributes (and subclasses) are instantiated, so unrelated or unloadable attributes are ignored.
     *
     * @param ReflectionClass<T>|ReflectionMethod $reflection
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
