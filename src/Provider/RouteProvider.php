<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Provider;

use MarekSkopal\Router\Exception\InvalidRouteException;
use MarekSkopal\Router\Route\RouteDefinition;
use MarekSkopal\Router\Scanner\ClassScanner;
use Nette\Utils\Finder;

/** @internal Not part of the public API; use RouterBuilder. May change in any release. */
final class RouteProvider
{
    public function __construct(private readonly string $directory)
    {
    }

    /** @return list<RouteDefinition> */
    public function getRoutes(): array
    {
        $routes = [];

        // Sorted so the route order does not depend on the filesystem
        $phpFiles = Finder::findFiles($this->directory . '/**/*.php')->sortByName();

        foreach ($phpFiles as $phpFile) {
            $filePath = $phpFile->getPathname();

            foreach (new ClassScanner($filePath)->findClasses() as $class) {
                if (!class_exists($class)) {
                    throw new InvalidRouteException(sprintf(
                        'Class %s found in %s cannot be autoloaded. Check that its namespace matches the autoloader configuration.',
                        $class,
                        $filePath,
                    ));
                }

                foreach (new ClassRouteProvider($class)->getRoutes() as $route) {
                    $routes[] = $route;
                }
            }
        }

        return $routes;
    }
}
