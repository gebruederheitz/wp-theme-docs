<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Integration;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Icons;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Helper\AttributeReader;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\LegacyTraitShortcode;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Integration\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The bundled section templates in templates/, rendered by WordPress.
 */
class SectionTemplateTest extends TestCase
{
    public function testGenericSectionRendersItsAnchorAndContent(): void
    {
        $html = $this->renderSection(
            new Generic(
                new DocumentationSection('Title', '<p>Body</p>', 'my-anchor'),
            ),
        );

        $this->assertMatchesRegularExpression(
            '~<a href="#" class="ghwp-invisible-anchor" id="my-anchor"></a>\s*' .
                '<div class="section-content">\s*<p>Body</p>\s*</div>~',
            $html,
        );
    }

    /**
     * The fixture plugin registers ShortcodeWithParameters (attribute) and
     * LegacyTraitShortcode (deprecated trait) when it loads.
     */
    public function testShortcodesSectionRendersARowPerRegisteredShortcode(): void
    {
        $html = $this->renderSection(new Shortcodes());

        $this->assertStringContainsString(
            '<pre><code>with-parameters</code></pre>',
            $html,
        );
        $this->assertStringContainsString('<td>size</td>', $html);
        $this->assertStringContainsString('<td>The image size.</td>', $html);
        $this->assertStringContainsString('rowspan="2"', $html);
        $this->assertStringContainsString(
            '<code lang="html">[with-parameters id=2 size=large /]</code>',
            $html,
        );
        $this->assertStringContainsString(
            '<pre><code>legacy</code></pre>',
            $html,
        );
        $this->assertStringContainsString('<td colspan="2">--</td>', $html);
    }

    /**
     * @return array<string, array{0: class-string}>
     */
    public static function documentedShortcodes(): array
    {
        return [
            'with parameters' => [ShortcodeWithParameters::class],
            'without parameters' => [LegacyTraitShortcode::class],
        ];
    }

    /**
     * Regression: a stray </td> in rows of shortcodes with parameters (#3).
     *
     * @param class-string $shortcodeClass
     */
    #[DataProvider('documentedShortcodes')]
    public function testShortcodeRowClosesEveryTagItOpens(
        string $shortcodeClass,
    ): void {
        $doc = AttributeReader::getShortcodeDocumentation($shortcodeClass);
        $this->assertNotNull($doc);

        $html = $this->capture(
            static fn() => (new Shortcodes())->renderRow($doc),
        );

        foreach (['tr', 'td'] as $tag) {
            $this->assertSame(
                preg_match_all("~<$tag\\b~", $html),
                preg_match_all("~</$tag>~", $html),
                "Unbalanced <$tag> in:\n$html",
            );
        }
    }

    /**
     * Lists the icon partials of the active (child) theme and previews each
     * through get_template_part().
     */
    public function testIconsSectionPreviewsEachIconPartialOfTheTheme(): void
    {
        $html = $this->renderSection(new Icons());

        $this->assertStringContainsString(
            '<input type="text" readonly value="social/facebook" />',
            $html,
        );
        $this->assertStringContainsString(
            '<svg class="facebook" aria-hidden="true"></svg>',
            $html,
        );
        $this->assertStringContainsString(
            '<svg class="arrow-right" aria-hidden="true"></svg>',
            $html,
        );
    }

    private function renderSection(Generic|Shortcodes|Icons $section): string
    {
        $page = new AdminPage('ghwp-test');

        return $this->capture(static fn() => $section->render($page));
    }
}
