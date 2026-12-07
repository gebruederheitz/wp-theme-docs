<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithOneSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithTwoSections;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\StaticSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Support\TestCase;
use Gebruederheitz\Wordpress\AdminPage\Tests\Support\WpEnv;

class AdminPageTest extends TestCase
{
    public function testRegistersSubmenuPageOnAdminMenuWithDefaults(): void
    {
        $page = new AdminPage('extras');

        $this->assertSame([], WpEnv::callsTo('add_submenu_page'));

        WpEnv::doAction('admin_menu');

        $this->assertSame(
            [
                [
                    'themes.php',
                    'Extras',
                    'Extras',
                    'edit_posts',
                    'extras',
                    [$page, 'renderSubmenu'],
                ],
            ],
            WpEnv::callsTo('add_submenu_page'),
        );
    }

    public function testFactoryPassesAllArgumentsToTheSubmenu(): void
    {
        $page = AdminPage::factory(
            'tools-page',
            'Tools Title',
            'tools.php',
            'Tools Menu',
            null,
            'my-domain',
        );
        WpEnv::doAction('admin_menu');

        $this->assertInstanceOf(AdminPage::class, $page);
        $this->assertSame('Tools Title', $page->getTitle());
        $this->assertSame('my-domain', $page->getI18nNamespace());
        $this->assertSame(
            [
                'tools.php',
                'Tools Menu',
                'Tools Menu',
                'edit_posts',
                'tools-page',
                [$page, 'renderSubmenu'],
            ],
            WpEnv::callsTo('add_submenu_page')[0],
        );
        $this->assertContains(
            ['Tools Menu', 'my-domain'],
            WpEnv::callsTo('__'),
        );
    }

    public function testSectionsHookIsPrefixedWithTheMenuSlug(): void
    {
        $page = new AdminPage('extras');

        $this->assertSame(
            'ghwp_filter_sections_extras',
            $page->getSectionsHook(),
        );
    }

    public function testSectionsComeFromTheSectionsHookInRegistrationOrder(): void
    {
        $page = new AdminPage('extras');
        $first = new StaticSection('First');
        $second = new StaticSection('Second');
        $third = new StaticSection('Third');
        $fromFilter = new StaticSection('From filter');

        $result = $page->addSection($first)->addSections([$second, $third]);
        add_filter(
            'ghwp_filter_sections_extras',
            fn(array $sections) => [...$sections, $fromFilter],
        );

        $this->assertSame($page, $result);
        $this->assertSame(
            [$first, $second, $third, $fromFilter],
            $page->getSections(),
        );
    }

    public function testSectionsAreScopedToTheirPage(): void
    {
        $page = new AdminPage('one');
        $other = new AdminPage('two');
        $section = new StaticSection();

        $page->addSection($section);

        $this->assertSame([$section], $page->getSections());
        $this->assertSame([], $other->getSections());
    }

    public function testRendersTheDefaultPageTemplateWithThePage(): void
    {
        $page = new AdminPage('extras', 'My Page');

        $html = $this->capture(fn() => $page->renderSubmenu());

        [$template, , $args] = WpEnv::callsTo('load_template')[0];
        $this->assertSame(
            realpath(__DIR__ . '/../templates/documentation-page.php'),
            realpath($template),
        );
        $this->assertSame([$page], $args);
        $this->assertStringContainsString(
            '<h1 class="ghwp-docs-title">My Page</h1>',
            $html,
        );
    }

    public function testThemeCanOverrideThePageTemplateAtTheDefaultPath(): void
    {
        WpEnv::$themeTemplates[
            'template-parts/meta/docs/documentation-page.php'
        ] = $this->fixture(
            'theme/template-parts/meta/docs/documentation-page.php',
        );
        $page = new AdminPage('extras', 'My Page');

        $html = $this->capture(fn() => $page->renderSubmenu());

        $this->assertSame(
            '<h1 class="theme-override">My Page</h1>',
            trim($html),
        );
    }

    public function testOverridePathArgumentReplacesTheDefaultOverridePath(): void
    {
        $custom = $this->fixture(
            'theme/template-parts/meta/docs/documentation-page.php',
        );
        WpEnv::$themeTemplates['custom/page.php'] = $custom;
        $page = new AdminPage(
            'extras',
            'My Page',
            null,
            null,
            'custom/page.php',
        );

        $this->capture(fn() => $page->renderSubmenu());

        $this->assertSame($custom, WpEnv::callsTo('load_template')[0][0]);
    }

    public function testProcessGenericSectionsAddsOneSectionPerAttributeSortedByClass(): void
    {
        DocumentationSection::register(ModuleWithTwoSections::class);
        DocumentationSection::register(new ModuleWithOneSection());
        $page = new AdminPage('extras');

        $result = $page->processGenericSections();

        $this->assertSame($page, $result);
        $sections = $page->getSections();
        $this->assertContainsOnlyInstancesOf(Generic::class, $sections);
        $this->assertSame(
            ['Another module', 'Markdown section', 'HTML section'],
            array_map(fn($section) => $section->getTitle(), $sections),
        );
    }

    public function testProcessGenericSectionsWithoutRegisteredClassesAddsNothing(): void
    {
        $page = (new AdminPage('extras'))->processGenericSections();

        $this->assertSame([], $page->getSections());
    }
}
