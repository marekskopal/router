# Changelog

All notable changes to `marekskopal/router` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.0.0] - 2026-12-18

### Added
- Route attributes are repeatable: one method or class can carry several routes (e.g. `GET` and `HEAD`, or two paths).
- `RouteConflictException` when two different handlers' routes match the same requests. Routes are compared the way league/route registers them in FastRoute: `users` and `/users`, `/users/{id}` and `/users/{uid}`, `{id:number}` and `{id:[0-9]+}`, and every variant of an optional segment collide.
- `InvalidRouteException` for routes that cannot be dispatched: an invalid path (e.g. a repeated placeholder), on a non-public method, a class-level route without `__invoke()`, or a scanned class that cannot be autoloaded.

### Changed

See [UPGRADE.md](UPGRADE.md) for migrating from 1.x.

- **BC break:** PHP 8.4 or newer is required; support for PHP 8.3 is dropped.
- **BC break:** `RouteProvider::getRoutes()` and `ClassRouteProvider::getRoutes()` return `list<RouteDefinition>` instead of `array<string, Route>` keyed by handler. `RouterBuilder` usage is unchanged.
- **BC break:** `RouteProvider`, `ClassRouteProvider`, `ClassScanner` and `RouteDefinition` are `final` and `@internal`. The public API is `RouterBuilder`, the route attributes, `HttpMethodEnum` and the exceptions.
- **BC break:** `build()` throws on conflicting or undispatchable routes, which previously failed only at dispatch time.
- Routes are registered in a stable order: files sorted by name, static routes before variable ones, otherwise in declaration order. Registering a static route after a variable route that matches it (`/users/me` after `/users/{id}`) no longer makes FastRoute fail.
- CI tests PHP 8.4, 8.5 and 8.6.
- Declared the `ext-tokenizer` requirement (the class scanner uses `PhpToken`).
- `nikic/fast-route` is a direct dependency (it was already required by `league/route`), used to validate routes.
- Narrowed `psr/simple-cache` to `^3.0`, the only version every supported `league/route` release allows.
- Bumped PHPUnit to 13.5.
- Routes are cached as plain arrays (`handler`, `method`, `path`) instead of serialized `Route` objects. The default cache key is now `marekskopal_router.routes.<hash of the class directories>`, so builders scanning different directories no longer share an entry; entries under the old `routes` key are no longer read, and a cached value in the old format is rebuilt.

## [1.3.1] - 2026-12-18

### Fixed
- A single-segment namespace (`namespace App;`) was skipped by the class scanner, which then used the next qualified name in the file (often a `use` statement) as the namespace. Classes in the global namespace got a leading backslash, and the second block of braced namespaces kept the first block's namespace.
- Attributes other than `Route` were instantiated during the scan, so an attribute whose class is not installed crashed the build.
- Routes on inherited methods were registered under the parent and again under every subclass, which made league/route throw "Cannot register two routes matching" at dispatch. A subclass now keeps an inherited route only when the parent does not register it itself (the parent is abstract or outside the scanned directories).
- Abstract classes were registered as route handlers although they cannot be instantiated.
- An invalid cached value (corrupted, or a foreign value under the same key) caused a fatal error; it is now detected and the routes are rebuilt.

### Changed
- Test suite now covers 100% of the code and no longer reports risky tests under strict coverage metadata.
- Bumped development dependencies (PHPStan 2.4, PHPUnit 12.5.50, Slevomat Coding Standard 8.32).

### Removed
- Unused `spatie/ray` development dependency.

## [1.3.0] - 2026-07-14

### Added
- Support for `league/route` 7.0; the constraint now allows `^6.2 || ^7.0`.
- CI workflow (PHPStan, PHPCS, PHPUnit) with a matrix covering PHP 8.3/8.4 and highest/lowest dependency versions.
- `.gitattributes` to exclude development files from distribution archives.

### Fixed
- Homepage link in `composer.json`.

## [1.2.0] - 2026-03-10

### Added
- Support for registering routes from multiple class directories.

### Changed
- Raised PHPStan to the maximum analysis level.
- Updated Composer dependencies.

## [1.1.0] - 2024-11-18

### Changed
- Upgraded to `league/route` `^6.0`.
- Updated PHPStan configuration.

### Fixed
- Route handler call resolution.
- `missingType.generics` PHPStan error.

## [1.0.1] - 2024-04-06

### Fixed
- Token count variable handling in the class scanner.

## [1.0.0] - 2024-04-06

### Added
- Initial release: PHP 8 attribute-based route registration on top of `league/route`.
- `Route` attribute plus per-method convenience attributes (`RouteGet`, `RoutePost`, `RoutePut`, `RouteDelete`, `RoutePatch`, `RouteHead`, `RouteOptions`) for all HTTP methods.
- Route attribute discovery on both classes and methods.
- Route caching via a PSR-16 `CacheInterface`.

[Unreleased]: https://github.com/marekskopal/router/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/marekskopal/router/compare/v1.3.1...v2.0.0
[1.3.1]: https://github.com/marekskopal/router/compare/v1.3.0...v1.3.1
[1.3.0]: https://github.com/marekskopal/router/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/marekskopal/router/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/marekskopal/router/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/marekskopal/router/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/marekskopal/router/releases/tag/v1.0.0
