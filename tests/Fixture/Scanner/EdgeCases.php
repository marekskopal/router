<?php

declare(strict_types=1);

namespace ScannerFixture\EdgeCases;

final class /* comment */ Commented
{
    public function make(): object
    {
        $name = self::class;

        return new class ($name) {
            public function __construct(public string $name)
            {
            }
        };
    }
}

class Second
{
}
