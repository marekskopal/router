# Upgrade guide

## From 1.x to 2.0

Most applications only call `RouterBuilder` and need no code changes. Work through the steps below in order.

### 1. Requirements

- PHP 8.4 or newer (PHP 8.3 is no longer supported).
- The `tokenizer` extension. It is enabled in almost every PHP build, but it is now declared in `composer.json`.
- `psr/simple-cache` 3.x. Every supported `league/route` release already required it.

```sh
composer require marekskopal/router:^2.0
```

### 2. Run `build()` once and fix what it reports

`build()` now validates routes that used to fail only when a request reached them, or that league/route rejected on the first request. Build the router once, e.g. in a test or a deploy step, and fix any exception:

| Exception | Cause | Fix |
|---|---|---|
| `RouteConflictException` | Two handlers' routes match the same requests: the same method and path (`/users` and `users`), placeholders that differ only in name (`/users/{id}` and `/users/{uid}`), equivalent patterns (`{id:number}` and `{id:[0-9]+}`), or a variant of an optional segment (`/posts[/{id}]` and `/posts`). | Change one of the paths or methods, or remove one route. |
| `InvalidRouteException` | An invalid path (e.g. `/users/{id}/{id}`). | Fix the path. |
| `InvalidRouteException` | A route attribute on a `private` or `protected` method. | Make the method `public`. |
| `InvalidRouteException` | A class-level route on a class without `__invoke()`. | Add `__invoke()`, or move the attribute onto a method. |
| `InvalidRouteException` | A class in the class directories cannot be autoloaded. | Make its namespace match your autoloader configuration, or move the file out of the class directories. |

Before 2.0, routes registered in the order the filesystem listed the files, which could differ between machines. They are now registered in a stable order: static routes first, then in declaration order with files sorted by name. If two variable routes overlap (`/users/{id:\d+}` and `/users/{slug}`), check that the one you want to win is declared first.

### 3. Clear the route cache

Routes are now cached as plain arrays, under a key derived from the class directories (`marekskopal_router.routes.<hash>`) instead of `routes`.

- With the default key, the new key is used automatically. You can delete the old `routes` entry.
- With `setCacheKey()`, a value in the 1.x format is detected and rebuilt automatically. Clearing the entry on deploy, as before, is enough.

### 4. Code that used the providers or the scanner directly

`RouteProvider`, `ClassRouteProvider`, `ClassScanner` and `RouteDefinition` are now `final` and `@internal`, so they may change in any release. Use `RouterBuilder` instead. If you still call the providers, note that `getRoutes()` returns `list<RouteDefinition>` instead of `array<string, Route>` keyed by handler:

```php
// 1.x
foreach ($provider->getRoutes() as $handler => $route) {
    $route->getMethod();
    $route->getPath();
}

// 2.0
foreach ($provider->getRoutes() as $route) {
    $route->handler;
    $route->method;
    $route->path;
}
```

### New in 2.0

Route attributes are repeatable, so one handler can serve several methods or paths:

```php
#[RouteGet('/api/status')]
#[RouteHead('/api/status')]
public function status(): void
{
}
```
