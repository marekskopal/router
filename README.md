# Attributes extension for `league/route` router

## Install

```sh
composer require marekskopal/router
```

## Usage

Create `Router` instance with `RouterBuilder` and set class directories of your controllers or actions. Optionally you can set `CacheInterface` instance for caching routes.

```php
use MarekSkopal\Router\Builder\RouterBuilder;

$router = (new RouterBuilder())
    ->setClassDirectories([__DIR__ . '/../Controllers'])
    ->setCache(new Cache()) // optional
    ->build();
```    

Add `Route` (or `RouteGet`,`RoutePost`,`RoutePut`,`RouteDelete`...) attribute on Class or Method you want to route to.

```php
use MarekSkopal\Router\Attribute\Route;
use MarekSkopal\Router\Attribute\RoutePost;

class MyController
{
    #[Route('/api/my/name')]
    public function getName(): void
    {
    }
    
    #[RoutePost('/api/my/address')]
    public function postAddress(): void
    {
    }
}
```

```php
use MarekSkopal\Router\Attribute\RouteGet;

#[RouteGet('/api/my/action')]
class MyAction
{
    public function __invoke(): void
    {
    }
}
```

Route attributes are repeatable, so one handler can serve several methods or paths.

```php
use MarekSkopal\Router\Attribute\RouteGet;
use MarekSkopal\Router\Attribute\RouteHead;

class MyController
{
    #[RouteGet('/api/status')]
    #[RouteHead('/api/status')]
    public function status(): void
    {
    }
}
```

### Validation

- Routed methods must be public, and a class-level route needs an `__invoke()` method. Otherwise `build()` throws `InvalidRouteException`. It is also thrown when a class found in the class directories cannot be autoloaded.
- Two different handlers for the same method and path make `build()` throw `RouteConflictException`.

### Inheritance

A routed method declared on a parent class is registered once, for the class that declares it. When the parent is abstract or lives outside the class directories, its concrete subclasses get the route instead.

### Security

Every class found in the class directories is loaded through the autoloader, so its file is executed. Point the builder only at your own controller directories, never at upload, cache or vendor directories.

### Cache

Without a cache, the class directories are scanned on every `build()`. In production, set a cache: routes are then read from it until the entry is cleared, so clear it on deploy. The routes are stored as plain arrays under a key derived from the class directories (`marekskopal_router.routes.<hash>`); set your own with `setCacheKey()`.
