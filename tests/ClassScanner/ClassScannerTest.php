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

    /** @param list<string> $expectedClasses */
    #[TestWith([__DIR__ . '/../Fixture/Scanner/SingleSegmentNamespace.php', ['ScannerFixture\\SingleSegmentNamespace']])]
    #[TestWith([__DIR__ . '/../Fixture/Scanner/GlobalNamespace.php', ['ScannerFixtureGlobalNamespace']])]
    #[TestWith([__DIR__ . '/../Fixture/Scanner/BracedNamespaces.php', ['ScannerFixture\\Braced\\First', 'ScannerFixtureBracedGlobal']])]
    #[TestWith(
        [__DIR__ . '/../Fixture/Scanner/EdgeCases.php', ['ScannerFixture\\EdgeCases\\Commented', 'ScannerFixture\\EdgeCases\\Second']],
    )]
    public function testGetClassesResolvesNamespacesExactly(string $filePath, array $expectedClasses): void
    {
        // Regression: a single-segment namespace used to be skipped and replaced by the next qualified name
        // in the file (e.g. from a `use` statement), and global classes got a leading backslash.
        self::assertSame($expectedClasses, (new ClassScanner($filePath))->findClasses());
    }

    public function testFindClassesInCodeIgnoresClassConstantAndAnonymousClass(): void
    {
        $code = '<?php namespace A; $x = Foo::class; $y = new class {}; $z = new class () extends B {};';

        self::assertSame([], ClassScanner::findClassesInCode($code));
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
