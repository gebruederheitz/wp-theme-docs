<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithOneSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithTwoSections;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\StaticSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support\TestCase;

class AdminPageTest extends TestCase
{
    public function testRegistersItsMenuOnAdminMenu(): void
    {
        $page = new AdminPage('extras');

        $this->assertSame(
            [[$page, 'onAdminMenu']],
            $this->wp->actionsFor('admin_menu'),
        );
        $this->assertSame([], $this->wp->callsTo('addSubmenuPage'));
    }

    public function testAddsASubmenuPageWithDefaults(): void
    {
        $page = new AdminPage('extras');

        $page->onAdminMenu();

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
            $this->wp->callsTo('addSubmenuPage'),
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

        $page->onAdminMenu();

        $this->assertInstanceOf(AdminPage::class, $page);
        $this->assertSame('Tools Title', $page->getTitle());
        $this->assertSame('my-domain', $page->getI18nNamespace());
        $this->assertSame(
            [
                [
                    'tools.php',
                    'Tools Menu',
                    'Tools Menu',
                    'edit_posts',
                    'tools-page',
                    [$page, 'renderSubmenu'],
                ],
            ],
            $this->wp->callsTo('addSubmenuPage'),
        );
    }

    public function testMenuTitleDefaultsToThePageTitle(): void
    {
        $page = new AdminPage('extras', 'My Page');

        $page->onAdminMenu();

        [[, $pageTitle, $menuTitle]] = $this->wp->callsTo('addSubmenuPage');
        $this->assertSame('My Page', $pageTitle);
        $this->assertSame('My Page', $menuTitle);
    }

    public function testSubmenuTitlesAreTranslatedInThePagesTextDomain(): void
    {
        $this->wp->translations['my-domain']['Tools'] = 'Werkzeuge';
        $page = new AdminPage('tools', null, null, 'Tools', null, 'my-domain');

        $page->onAdminMenu();

        [[, $pageTitle, $menuTitle]] = $this->wp->callsTo('addSubmenuPage');
        $this->assertSame('Werkzeuge', $pageTitle);
        $this->assertSame('Werkzeuge', $menuTitle);
    }

    public function testNullTextDomainFallsBackToTheDefault(): void
    {
        $page = new AdminPage('extras', i18nNamespace: null);
        $fromFactory = AdminPage::factory('extras', i18nNamespace: null);

        $this->assertSame('ghwp', $page->getI18nNamespace());
        $this->assertSame('ghwp', $fromFactory->getI18nNamespace());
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
        // A theme adding a section with a plain add_filter().
        $this->wp->addFilter(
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

    public function testPageStylesAreEmptyWithoutCallbacks(): void
    {
        $this->assertSame('', (new AdminPage('extras'))->getPageStyles());
    }

    public function testPageStylesComeFromTheStylesHookWithThePage(): void
    {
        $page = new AdminPage('extras');
        $received = null;
        $this->wp->addFilter(AdminPage::HOOK_PAGE_STYLES, function (
            string $styles,
            AdminPage $filteredPage,
        ) use (&$received): string {
            $received = $filteredPage;

            return $styles . '.custom { color: red; }';
        });

        $this->assertSame('.custom { color: red; }', $page->getPageStyles());
        $this->assertSame($page, $received);
    }

    public function testPageStylesKeepCssButCannotCloseTheStyleElement(): void
    {
        $page = new AdminPage('extras');
        $this->wp->addFilter(
            AdminPage::HOOK_PAGE_STYLES,
            fn(string $styles): string => $styles .
                '@media (width<600px){a{color:red}} .list > li{content:"<b>"}' .
                '</style><script>alert("styles")</script></STYLE >',
        );

        $this->assertSame(
            '@media (width<600px){a{color:red}} .list > li{content:"<b>"}' .
                '<\\/style><script>alert("styles")</script><\\/style >',
            $page->getPageStyles(),
        );
    }

    public function testAddedStylesBelongToTheirPageOnly(): void
    {
        $page = new AdminPage('extras');
        $other = new AdminPage('other');

        $this->assertSame($page, $page->addStyles('.mine { color: red; }'));
        $this->assertSame(".mine { color: red; }\n", $page->getPageStyles());
        $this->assertSame('', $other->getPageStyles());
    }

    public function testAddedStylesComeInCallOrderBeforeTheStylesHook(): void
    {
        $page = (new AdminPage('extras'))
            ->addStyles('.first {}')
            ->addStyles('.second {}');
        $received = null;
        $this->wp->addFilter(AdminPage::HOOK_PAGE_STYLES, function (
            string $styles,
        ) use (&$received): string {
            $received = $styles;

            return $styles . '.filtered {}';
        });

        $this->assertSame(
            ".first {}\n.second {}\n.filtered {}",
            $page->getPageStyles(),
        );
        $this->assertSame('', $received);
    }

    public function testAddedStylesCannotCloseTheStyleElement(): void
    {
        $page = (new AdminPage('extras'))->addStyles(
            'a{content:"<b>"}</style><script>alert("styles")</script>',
        );

        $this->assertSame(
            'a{content:"<b>"}<\\/style><script>alert("styles")</script>' . "\n",
            $page->getPageStyles(),
        );
    }

    public function testRendersTheDefaultPageTemplateWithThePage(): void
    {
        $page = new AdminPage('extras');

        $page->renderSubmenu();

        $this->assertSame(
            ['template-parts/meta/docs/documentation-page.php'],
            $this->wp->callsTo('locateTemplate')[0],
        );
        [[$template, $loadOnce, $args]] = $this->wp->callsTo('loadTemplate');
        $this->assertIsString($template);
        $this->assertSame(
            realpath(__DIR__ . '/../../templates/documentation-page.php'),
            realpath($template),
        );
        $this->assertFalse($loadOnce);
        $this->assertSame([$page], $args);
    }

    public function testThemeCanOverrideThePageTemplateAtTheDefaultPath(): void
    {
        $this->wp->themeTemplates[
            'template-parts/meta/docs/documentation-page.php'
        ] = '/theme/template-parts/meta/docs/documentation-page.php';
        $page = new AdminPage('extras');

        $page->renderSubmenu();

        $this->assertSame(
            [
                [
                    '/theme/template-parts/meta/docs/documentation-page.php',
                    false,
                    [$page],
                ],
            ],
            $this->wp->callsTo('loadTemplate'),
        );
    }

    public function testOverridePathArgumentReplacesTheDefaultOverridePath(): void
    {
        $this->wp->themeTemplates['custom/page.php'] = '/theme/custom/page.php';
        $page = new AdminPage(
            'extras',
            'My Page',
            null,
            null,
            'custom/page.php',
        );

        $page->renderSubmenu();

        $this->assertSame(
            '/theme/custom/page.php',
            $this->wp->callsTo('loadTemplate')[0][0],
        );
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
        // ModuleWithOneSection < ModuleWithTwoSections; a class's own
        // sections keep their declaration order.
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

    public function testProcessGenericSectionsMissesClassesRegisteredAfterwards(): void
    {
        DocumentationSection::register(ModuleWithOneSection::class);
        $page = (new AdminPage('extras'))->processGenericSections();

        DocumentationSection::register(ModuleWithTwoSections::class);

        $this->assertSame(
            ['Another module'],
            array_map(
                fn($section) => $section->getTitle(),
                $page->getSections(),
            ),
        );
    }
}
