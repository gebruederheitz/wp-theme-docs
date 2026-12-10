<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Integration;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\StaticSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Integration\Support\TestCase;

/**
 * The bundled page template (templates/documentation-page.php), rendered by
 * WordPress's load_template().
 */
class PageTemplateTest extends TestCase
{
    public function testRendersTitleTableOfContentsAndEverySection(): void
    {
        (new AdminPage('ghwp-test', 'My Page'))->addSections([
            new StaticSection('First'),
            new StaticSection('Second'),
        ]);

        $html = $this->render();

        $this->assertStringContainsString(
            '<h1 class="ghwp-docs-title">My Page</h1>',
            $html,
        );
        $this->assertStringContainsString(
            '<a href="#section-0">First</a>',
            $html,
        );
        $this->assertStringContainsString(
            '<a href="#section-1">Second</a>',
            $html,
        );
        $this->assertStringContainsString(
            '<h2 id="section-1" class="ghwp-docs-section">Second</h2>',
            $html,
        );
        $this->assertStringContainsString(
            '<p class="default-partial">Second on My Page</p>',
            $html,
        );
    }

    /**
     * Regression: a stray ")" after the styles filter output (6ede3d1).
     */
    public function testStyleBlockEndsAfterTheLastRuleWithoutAStylesFilter(): void
    {
        new AdminPage('ghwp-test');

        $this->assertMatchesRegularExpression(
            '~\}\s*</style>~',
            $this->render(),
        );
    }

    /**
     * Regression: a stray ")" after the styles filter output (6ede3d1).
     */
    public function testStylesFilterGetsThePageAndEndsTheStyleBlock(): void
    {
        $page = new AdminPage('ghwp-test');
        $received = null;
        add_filter(
            'ghwp_filter_documentation_page_styles',
            static function (string $styles, AdminPage $filteredPage) use (
                &$received,
            ): string {
                $received = $filteredPage;

                return $styles . '.custom { color: red; }';
            },
            10,
            2,
        );

        $html = $this->render();

        $this->assertSame($page, $received);
        $this->assertMatchesRegularExpression(
            '~\.custom \{ color: red; \}\s*</style>~',
            $html,
        );
    }

    public function testTemplateStringsAreTranslatedInThePagesTextDomain(): void
    {
        (new AdminPage('ghwp-test', i18nNamespace: 'my-theme'))->addSection(
            new Shortcodes(),
        );
        add_filter(
            'gettext',
            static fn(
                string $translation,
                string $text,
                string $domain,
            ) => $domain === 'my-theme' && $text === 'Beschreibung'
                ? 'Description'
                : $translation,
            10,
            3,
        );

        $this->assertStringContainsString(
            '<th>Description</th>',
            $this->render(),
        );
    }

    private function render(): string
    {
        $this->buildAdminMenu();

        return $this->renderAdminPage('themes.php', 'ghwp-test');
    }
}
