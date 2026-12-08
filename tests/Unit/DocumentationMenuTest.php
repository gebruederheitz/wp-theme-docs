<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithOneSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\StaticSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support\TestCase;

class DocumentationMenuTest extends TestCase
{
    public function testIsTheThemeHelpPageUnderAppearance(): void
    {
        $menu = new DocumentationMenu();

        $menu->onAdminMenu();

        $this->assertContains(
            [$menu, 'onAdminMenu'],
            $this->wp->actionsFor('admin_menu'),
        );
        $this->assertSame('Help for the /ghWP theme', $menu->getTitle());
        $this->assertSame(
            'ghwp_filter_sections_ghwp-help',
            $menu->getSectionsHook(),
        );
        $this->assertSame(
            [
                [
                    'themes.php',
                    'Theme-Help',
                    'Theme-Help',
                    'edit_posts',
                    'ghwp-help',
                    [$menu, 'renderSubmenu'],
                ],
            ],
            $this->wp->callsTo('addSubmenuPage'),
        );
        $this->assertContains(
            ['Theme-Help', 'ghwp'],
            $this->wp->callsTo('translate'),
        );
    }

    public function testTakesSectionsAndTitleThroughTheConstructor(): void
    {
        $section = new StaticSection();

        $menu = new DocumentationMenu([$section], 'Theme Docs!');

        $this->assertSame('Theme Docs!', $menu->getTitle());
        $this->assertSame([$section], $menu->getSections());
    }

    public function testOverridePathArgumentReplacesTheDefaultOverridePath(): void
    {
        $this->wp->themeTemplates['custom/help.php'] = '/theme/custom/help.php';
        $menu = new DocumentationMenu(overridePath: 'custom/help.php');

        $menu->renderSubmenu();

        $this->assertSame(
            [['/theme/custom/help.php', false, [$menu]]],
            $this->wp->callsTo('loadTemplate'),
        );
    }

    public function testDoesNotProcessGenericSectionsByDefault(): void
    {
        DocumentationSection::register(ModuleWithOneSection::class);

        $menu = new DocumentationMenu();

        $this->assertSame([], $menu->getSections());
    }

    public function testProcessesGenericSectionsWhenAsked(): void
    {
        DocumentationSection::register(ModuleWithOneSection::class);

        $menu = new DocumentationMenu(processGenericSections: true);

        $sections = $menu->getSections();
        $this->assertCount(1, $sections);
        $this->assertContainsOnlyInstancesOf(Generic::class, $sections);
        $this->assertSame('Another module', $sections[0]->getTitle());
    }
}
