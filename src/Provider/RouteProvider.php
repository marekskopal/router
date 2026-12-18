<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Provider;

use MarekSkopal\Router\Attribute\Route;
use MarekSkopal\Router\Scanner\ClassScanner;
use Nette\Utils\Finder;

class RouteProvider
{
    public function __construct(private readonly string $directory)
    {
    }

    /** @return array<string,Route> */
    public function getRoutes(): array
    {
        $routes = [];

        $phpFiles = Finder::findFiles($this->directory . '/**/*.php');

        foreach ($phpFiles as $phpFile) {
            $classScanner = new ClassScanner($phpFile->getPathname());

            foreach ($classScanner->findClasses() as $class) {
                foreach ((new ClassRouteProvider($class))->getRoutes() as $handler => $route) {
                    $routes[$handler] = $route;
                }
            }
        }

        return $routes;
    }
}
