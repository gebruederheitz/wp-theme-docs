<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Integration;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithOneSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Integration\Support\TestCase;

/**
 * The help page as WordPress's load order builds it: the fixture plugin
 * registers documented classes when it loads and on init; the fixture theme
 * builds the DocumentationMenu in its functions.php, in between.
 */
class ThemeHelpPageTest extends TestCase
{
    public function testShowsGenericSectionsOfClassesRegisteredBeforeTheThemeLoaded(): void
    {
        $html = $this->renderHelpPage();

        // ModuleWithTwoSections, through the attribute
        $this->assertStringContainsString('>Markdown section</h2>', $html);
        $this->assertStringContainsString('id="markdown-section"', $html);
        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringContainsString('>HTML section</h2>', $html);
        // LegacyTraitModule, through the deprecated trait
        $this->assertStringContainsString('>Legacy module</h2>', $html);
    }

    /**
     * processGenericSections() reads the registered classes once, when the
     * theme builds the page: a class registered on init is missed.
     */
    public function testMissesGenericSectionsOfClassesRegisteredOnInit(): void
    {
        $this->assertContains(
            ModuleWithOneSection::class,
            apply_filters(AdminPage::HOOK_DOC_SECTIONS, []),
        );

        $this->assertStringNotContainsString(
            'Another module',
            $this->renderHelpPage(),
        );
    }

    /**
     * The Shortcodes section reads the registered classes when it renders, so
     * a class registered on init is listed.
     */
    public function testListsShortcodesRegisteredOnInit(): void
    {
        $this->assertStringContainsString(
            '<pre><code>without-parameters</code></pre>',
            $this->renderHelpPage(),
        );
    }

    private function renderHelpPage(): string
    {
        $this->themeHelpPage();
        $this->buildAdminMenu();

        return $this->renderAdminPage(
            'themes.php',
            DocumentationMenu::MENU_SLUG,
        );
    }
}
