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
     * @return array<string, array{0: AbstractAdminPageSection, 1: string, 2: string}>
     */
    public static function builtInSections(): array
    {
        return [
            'shortcodes' => [
                new Shortcodes(),
                'template-parts/meta/docs/shortcodes.php',
                'templates/shortcodes.php',
            ],
            'icons' => [
                new Icons(),
                'template-parts/meta/docs/icons.php',
                'templates/icons.php',
            ],
            'generic (no override path)' => [
                new Generic(new DocumentationSection('Title', '')),
                '',
                'templates/generic.php',
            ],
        ];
    }

    #[DataProvider('builtInSections')]
    public function testBuiltInSectionLooksForItsOverrideInTheTheme(
        AbstractAdminPageSection $section,
        string $overridePath,
        string $defaultPartial,
    ): void {
        $section->render(new AdminPage('extras'));

        $this->assertSame(
            [[$overridePath]],
            $this->wp->callsTo('locateTemplate'),
        );
    }

    #[DataProvider('builtInSections')]
    public function testBuiltInSectionFallsBackToItsBundledPartial(
        AbstractAdminPageSection $section,
        string $overridePath,
        string $defaultPartial,
    ): void {
        $section->render(new AdminPage('extras'));

        $this->assertSame(
            realpath(__DIR__ . '/../../' . $defaultPartial),
            realpath($this->wp->callsTo('loadTemplate')[0][0]),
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
