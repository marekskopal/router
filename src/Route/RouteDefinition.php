<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Route;

use MarekSkopal\Router\Enum\HttpMethodEnum;

/**
 * A discovered route reduced to scalars, so it can be cached without serializing objects.
 *
 * @internal Not part of the public API; use RouterBuilder. May change in any release.
 */
final readonly class RouteDefinition
{
    public function __construct(public string $handler, public HttpMethodEnum $method, public string $path)
    {
    }

    /** Returns null when the value is not a well-formed route array (corrupted or outdated cache entry). */
    public static function fromArray(mixed $data): ?self
    {
        if (!is_array($data)) {
            return null;
        }

        $handler = $data['handler'] ?? null;
        $method = $data['method'] ?? null;
        $path = $data['path'] ?? null;

        if (!is_string($handler) || !is_string($method) || !is_string($path)) {
            return null;
        }

        $methodEnum = HttpMethodEnum::tryFrom($method);
        if ($methodEnum === null) {
            return null;
        }

        return new self($handler, $methodEnum, $path);
    }

    /** @return array{handler: string, method: string, path: string} */
    public function toArray(): array
    {
        return [
            'handler' => $this->handler,
            'method' => $this->method->value,
            'path' => $this->path,
        ];
    }

    /** Method and path as league/route matches them (it prefixes the path with a single slash). */
    public function getMatchKey(): string
    {
        return $this->method->value . ' /' . ltrim($this->path, '/');
    }
}
