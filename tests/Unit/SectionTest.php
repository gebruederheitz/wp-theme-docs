<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit;

use Gebruederheitz\Wordpress\AdminPage\AbstractAdminPageSection;
use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Icons;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\StaticSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * What every section inherits from AbstractAdminPageSection: joining a page
 * and choosing its template.
 */
class SectionTest extends TestCase
{
    public function testOnPageSectionsAppendsTheSection(): void
    {
        $existing = new StaticSection('Existing');
        $section = new StaticSection('New');

        $this->assertSame(
            [$existing, $section],
            $section->onPageSections([$existing]),
        );
    }

    public function testRendersItsDefaultPartialWithPageAndSection(): void
    {
        $page = new AdminPage('extras');
        $section = new StaticSection('Static');

        $section->render($page);

        $this->assertSame(
            [[StaticSection::DEFAULT_PARTIAL, false, [$page, $section]]],
            $this->wp->callsTo('loadTemplate'),
        );
    }

    public function testThemeOverrideReplacesTheDefaultPartial(): void
    {
        $this->wp->themeTemplates['custom/static-section.php'] =
            '/theme/custom/static-section.php';
        $page = new AdminPage('extras');
        $section = new StaticSection('Static', 'custom/static-section.php');

        $section->render($page);

        $this->assertSame(
            [['/theme/custom/static-section.php', false, [$page, $section]]],
            $this->wp->callsTo('loadTemplate'),
        );
    }

    /**
     * The override paths are public API: themes put their templates there.
     *
     * @return array<string, array{0: callable(): AbstractAdminPageSection, 1: string}>
     */
    public static function overridableSections(): array
    {
        return [
            'shortcodes' => [
                fn() => new Shortcodes(),
                'template-parts/meta/docs/shortcodes.php',
            ],
            'icons' => [
                fn() => new Icons(),
                'template-parts/meta/docs/icons.php',
            ],
        ];
    }

    /**
     * @param callable(): AbstractAdminPageSection $createSection
     */
    #[DataProvider('overridableSections')]
    public function testBuiltInSectionLooksForItsOverrideInTheTheme(
        callable $createSection,
        string $overridePath,
    ): void {
        $createSection()->render(new AdminPage('extras'));

        $this->assertContains(
            [$overridePath],
            $this->wp->callsTo('locateTemplate'),
        );
    }

    /**
     * @return array<string, array{0: callable(): AbstractAdminPageSection, 1: string}>
     */
    public static function bundledPartials(): array
    {
        return [
            'shortcodes' => [
                fn() => new Shortcodes(),
                'templates/shortcodes.php',
            ],
            'icons' => [fn() => new Icons(), 'templates/icons.php'],
            'generic' => [
                fn() => new Generic(new DocumentationSection('Title', '')),
                'templates/generic.php',
            ],
        ];
    }

    /**
     * @param callable(): AbstractAdminPageSection $createSection
     */
    #[DataProvider('bundledPartials')]
    public function testBuiltInSectionFallsBackToItsBundledPartial(
        callable $createSection,
        string $defaultPartial,
    ): void {
        $createSection()->render(new AdminPage('extras'));

        $template = $this->wp->callsTo('loadTemplate')[0][0];
        $this->assertIsString($template);
        $this->assertSame(
            realpath(__DIR__ . '/../../' . $defaultPartial),
            realpath($template),
        );
    }

    public function testBuiltInSectionsHaveDefaultAndCustomTitles(): void
    {
        $this->assertSame(
            'Available Shortcodes',
            (new Shortcodes())->getTitle(),
        );
        $this->assertSame('Mine', (new Shortcodes('Mine'))->getTitle());
        $this->assertSame('Available Icon-Partials', (new Icons())->getTitle());
        $this->assertSame('Mine', (new Icons('Mine'))->getTitle());
    }
}
