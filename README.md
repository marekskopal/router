# Attributes extension for `league/route` router

## Install

```sh
composer require marekskopal/router
```

Upgrading from 1.x? See [UPGRADE.md](UPGRADE.md).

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

`build()` checks every route the way league/route will register it, so mistakes fail at build time instead of on the first request:

- Two different handlers whose routes match the same requests throw `RouteConflictException`. Placeholder names and league/route's pattern shortcuts do not matter: `/users/{id}` and `/users/{uid}` clash, as do `{id:number}` and `{id:[0-9]+}`, and each variant of an optional segment (`/posts[/{id}]` clashes with `/posts`).
- An invalid path (e.g. a repeated placeholder), a routed method that is not public, a class-level route without `__invoke()`, or a class in the class directories that cannot be autoloaded throws `InvalidRouteException`.

Static routes are registered before variable ones, so `/users/me` and `/users/{id}` work together in any order. Otherwise routes keep their declared order (files sorted by name), which decides between overlapping variable routes such as `/users/{id:\d+}` and `/users/{slug}`.

### Inheritance

A routed method declared on a parent class is registered once, for the class that declares it. When the parent is abstract or lives outside the class directories, its concrete subclasses get the route instead.

### Security

Every class found in the class directories is loaded through the autoloader, so its file is executed. Point the builder only at your own controller directories, never at upload, cache or vendor directories.

### Cache

Without a cache, the class directories are scanned on every `build()`. In production, set a cache: routes are then read from it until the entry is cleared, so clear it on deploy. The routes are stored as plain arrays under a key derived from the class directories (`marekskopal_router.routes.<hash>`); set your own with `setCacheKey()`.
