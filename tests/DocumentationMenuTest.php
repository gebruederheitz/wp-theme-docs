<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithOneSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\StaticSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Support\TestCase;
use Gebruederheitz\Wordpress\AdminPage\Tests\Support\WpEnv;

class DocumentationMenuTest extends TestCase
{
    public function testIsTheThemeHelpPageUnderAppearance(): void
    {
        $menu = new DocumentationMenu();
        WpEnv::doAction('admin_menu');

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
            WpEnv::callsTo('add_submenu_page'),
        );
    }

    public function testTakesSectionsAndTitleThroughTheConstructor(): void
    {
        $section = new StaticSection();

        $menu = new DocumentationMenu([$section], 'Theme Docs!');

        $this->assertSame('Theme Docs!', $menu->getTitle());
        $this->assertSame([$section], $menu->getSections());
    }

    public function testProcessesGenericSectionsOnlyWhenAsked(): void
    {
        DocumentationSection::register(ModuleWithOneSection::class);

        $without = new DocumentationMenu();
        $this->assertSame([], $without->getSections());

        WpEnv::reset();
        DocumentationSection::register(ModuleWithOneSection::class);

        $with = new DocumentationMenu(processGenericSections: true);
        $this->assertContainsOnlyInstancesOf(
            Generic::class,
            $with->getSections(),
        );
        $this->assertCount(1, $with->getSections());
    }
}
