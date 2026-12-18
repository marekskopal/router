<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Scanner;

use PhpToken;
use const T_CLASS;
use const T_NAME_QUALIFIED;
use const T_NAMESPACE;
use const T_STRING;

/** @internal Not part of the public API; use RouterBuilder. May change in any release. */
final class ClassScanner
{
    public function __construct(private readonly string $filePath)
    {
    }

    /** @return list<class-string> */
    public function findClasses(): array
    {
        $fileContents = file_get_contents($this->filePath);
        if ($fileContents === false) {
            return [];
        }

        return self::findClassesInCode($fileContents);
    }

    /** @return list<class-string> */
    public static function findClassesInCode(string $code): array
    {
        /** @var list<class-string> $classes */
        $classes = [];
        $namespace = '';

        $tokens = PhpToken::tokenize($code);
        $tokensCount = count($tokens);

        for ($i = 0; $i < $tokensCount; $i++) {
            $token = $tokens[$i];

            if ($token->is(T_NAMESPACE)) {
                [$namespace, $i] = self::readNamespace($tokens, $i);

                continue;
            }

            if (!$token->is(T_CLASS)) {
                continue;
            }

            // The class name is the next meaningful token; anything else (`Foo::class`, `new class (...)`) is skipped
            for ($j = $i + 1; $j < $tokensCount; $j++) {
                if ($tokens[$j]->isIgnorable()) {
                    continue;
                }

                if ($tokens[$j]->is(T_STRING)) {
                    /** @var class-string $className */
                    $className = $namespace === '' ? $tokens[$j]->text : $namespace . '\\' . $tokens[$j]->text;
                    $classes[] = $className;
                }

                break;
            }
        }

        return $classes;
    }

    /**
     * Reads `namespace Foo;`, `namespace Foo\Bar;`, `namespace Foo { ... }` or global `namespace { ... }`.
     *
     * @param array<PhpToken> $tokens
     * @return array{string, int} namespace name and index of the token that ends the declaration
     */
    private static function readNamespace(array $tokens, int $namespaceIndex): array
    {
        $namespace = '';
        $i = $namespaceIndex + 1;

        while (isset($tokens[$i]) && !$tokens[$i]->is([';', '{'])) {
            if ($tokens[$i]->is([T_STRING, T_NAME_QUALIFIED])) {
                $namespace = $tokens[$i]->text;
            }

            $i++;
        }

        return [$namespace, $i];
    }
}
