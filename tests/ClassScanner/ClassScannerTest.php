<?php

declare(strict_types=1);

namespace MarekSkopal\Router\Tests\ClassScanner;

use MarekSkopal\Router\Scanner\ClassScanner;
use MarekSkopal\Router\Tests\TestFile\TestFileOneClass;
use MarekSkopal\Router\Tests\TestFile\TestFileThreeClass;
use MarekSkopal\Router\Tests\TestFile\TestFileTwoClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use const E_WARNING;

#[CoversClass(ClassScanner::class)]
class ClassScannerTest extends TestCase
{
    /** @param list<class-string> $expectedClasses */
    #[TestWith([__DIR__ . '/../TestFile/TestFileOneClass.php', 1, [TestFileOneClass::class]])]
    #[TestWith([__DIR__ . '/../TestFile/TestFileTwoClass.php', 2, [TestFileTwoClass::class, TestFileThreeClass::class]])]
    public function testGetClasses(string $filePath, int $expectedCount, array $expectedClasses): void
    {
        $classScanner = new ClassScanner($filePath);
        $classes = $classScanner->findClasses();

        $this->assertCount($expectedCount, $classes);
        foreach ($expectedClasses as $expectedClass) {
            $this->assertContains($expectedClass, $classes);
        }
    }

    public function testGetClassesReturnsEmptyListForUnreadableFile(): void
    {
        $classScanner = new ClassScanner(__DIR__ . '/../TestFile/NonExistentFile.php');

        // Swallow the warning from file_get_contents() so the scanner's fallback path is exercised
        set_error_handler(static fn (): bool => true, E_WARNING);

        try {
            $classes = $classScanner->findClasses();
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $classes);
    }
}
