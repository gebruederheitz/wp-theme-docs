<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Integration;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\StaticSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Integration\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Themes override the bundled templates through locate_template(): the
 * active child theme first, then its parent (tests/Fixtures/themes).
 */
class ThemeOverrideTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function sectionOverrides(): array
    {
        return [
            'in the child and the parent theme' => [
                'template-parts/ghwp-fixture/section-in-both.php',
                '<p class="child-override">Static on My Page</p>',
            ],
            'in the parent theme only' => [
                'template-parts/ghwp-fixture/section-in-parent.php',
                '<p class="parent-override">Static on My Page</p>',
            ],
            'in neither theme' => [
                'template-parts/ghwp-fixture/missing.php',
                '<p class="default-partial">Static on My Page</p>',
            ],
        ];
    }

    #[DataProvider('sectionOverrides')]
    public function testSectionUsesTheNearestOverrideOrItsDefaultPartial(
        string $overridePath,
        string $expected,
    ): void {
        $page = new AdminPage('ghwp-test', 'My Page');
        $section = new StaticSection('Static', $overridePath);

        $this->assertSame(
            $expected,
            trim($this->capture(static fn() => $section->render($page))),
        );
    }

    /**
     * As the README documents (#7), for a section's getOverridePath(): an
     * absolute path is not found even though the file exists.
     */
    public function testSectionIgnoresAnAbsoluteOverridePath(): void
    {
        $absolute = get_theme_file_path(
            'template-parts/ghwp-fixture/section-in-both.php',
        );
        $this->assertFileExists($absolute);
        $page = new AdminPage('ghwp-test', 'My Page');
        $section = new StaticSection('Static', $absolute);

        $this->assertSame(
            '<p class="default-partial">Static on My Page</p>',
            trim($this->capture(static fn() => $section->render($page))),
        );
    }

    /**
     * As the README documents (#7): override paths are relative to the
     * theme root. An absolute path, as get_theme_file_path() returns it, is
     * not found even though the file exists, and the bundled template is used.
     */
    public function testFindsARelativeOverridePathButNotAnAbsoluteOne(): void
    {
        $relative = 'template-parts/ghwp-fixture/page.php';
        $absolute = get_theme_file_path($relative);
        $this->assertFileExists($absolute);
        new AdminPage('relative-override', 'Relative', overridePath: $relative);
        new AdminPage('absolute-override', 'Absolute', overridePath: $absolute);

        $this->buildAdminMenu();

        $this->assertSame(
            '<h1 class="child-override">Relative</h1>',
            trim($this->renderAdminPage('themes.php', 'relative-override')),
        );
        $this->assertStringContainsString(
            '<h1 class="ghwp-docs-title">Absolute</h1>',
            $this->renderAdminPage('themes.php', 'absolute-override'),
        );
    }
}
