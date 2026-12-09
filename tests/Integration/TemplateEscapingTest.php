<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Integration;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Icons;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Helper\AttributeReader;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\IconsWithUnusualNames;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithMarkup;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithMarkupWithoutParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\StaticSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Integration\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The bundled templates escape late, by kind of value: plain text with
 * esc_html()/esc_attr(), intended HTML with wp_kses_post(), the styles
 * filter only kept from closing <style>. esc_html() and esc_attr() leave existing
 * entities alone, so values that already contain `&amp;` aren't encoded twice.
 */
class TemplateEscapingTest extends TestCase
{
    public function testPageAndSectionTitlesAreText(): void
    {
        (new AdminPage('ghwp-test', 'Q&A <draft> "1"'))->addSection(
            new StaticSection('Fish & <chips>'),
        );

        $html = $this->renderPage();

        $this->assertStringContainsString(
            '<h1 class="ghwp-docs-title">Q&amp;A &lt;draft&gt; &quot;1&quot;</h1>',
            $html,
        );
        $this->assertStringContainsString(
            '<a href="#section-0">Fish &amp; &lt;chips&gt;</a>',
            $html,
        );
        $this->assertStringContainsString(
            '<h2 id="section-0" class="ghwp-docs-section">Fish &amp; &lt;chips&gt;</h2>',
            $html,
        );
    }

    public function testExistingEntitiesInTitlesAreNotEncodedTwice(): void
    {
        new AdminPage('ghwp-test', 'Q&amp;A');

        $this->assertStringContainsString(
            '<h1 class="ghwp-docs-title">Q&amp;A</h1>',
            $this->renderPage(),
        );
    }

    /**
     * Section keys come from the sections filter, so they may be strings.
     */
    public function testSectionKeysAreEscapedInTheirLinksAndIds(): void
    {
        $page = new AdminPage('ghwp-test');
        add_filter(
            $page->getSectionsHook(),
            static fn(array $sections): array => [
                ...$sections,
                'a" onclick="alert(1)' => new StaticSection('Keyed'),
            ],
        );

        $html = $this->renderPage();

        $this->assertStringContainsString(
            '<a href="#section-a&quot; onclick=&quot;alert(1)">Keyed</a>',
            $html,
        );
        $this->assertStringContainsString(
            '<h2 id="section-a&quot; onclick=&quot;alert(1)" class="ghwp-docs-section">Keyed</h2>',
            $html,
        );
    }

    public function testTranslatedHeadingsAreText(): void
    {
        (new AdminPage('ghwp-test', i18nNamespace: 'ghwp-escaping'))
            ->addSection(new Shortcodes())
            ->addSection(new Icons());
        add_filter(
            'gettext',
            static fn(
                string $translation,
                string $text,
                string $domain,
            ): string => $domain === 'ghwp-escaping'
                ? $translation . ' & <i>'
                : $translation,
            10,
            3,
        );

        $html = $this->renderPage();

        foreach (
            [
                '<th>Shortcode',
                '<th colspan="2">Parameter',
                '<th>Beschreibung',
                '<th>Beispiele',
                '<th>Partial-Name',
                '<th>Preview',
            ]
            as $heading
        ) {
            $this->assertStringContainsString(
                $heading . ' &amp; &lt;i&gt;</th>',
                $html,
            );
        }
    }

    /**
     * CSS passes unchanged, including a "<" in range media queries and
     * strings; only "</style", in any case, is written as "<\\/style".
     */
    public function testStylesFilterKeepsCssButCannotCloseTheStyleElement(): void
    {
        new AdminPage('ghwp-test');
        add_filter(
            'ghwp_filter_documentation_page_styles',
            static fn(string $styles): string => $styles .
                '@media (width<600px){a{color:red}} .list > li{content:"<b>"}' .
                '</style><script>alert("styles")</script></STYLE >',
        );

        $html = $this->renderPage();

        $this->assertStringContainsString(
            '@media (width<600px){a{color:red}} .list > li{content:"<b>"}' .
                '<\\/style><script>alert("styles")</script><\\/style >',
            $html,
        );
        $this->assertSame(1, preg_match_all('~</style~i', $html));
    }

    /**
     * The row template renders shortcodes with and without parameters in
     * separate branches.
     *
     * @return array<string, array{0: class-string}>
     */
    public static function shortcodesWithMarkup(): array
    {
        return [
            'with parameters' => [ShortcodeWithMarkup::class],
            'without parameters' => [
                ShortcodeWithMarkupWithoutParameters::class,
            ],
        ];
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('shortcodesWithMarkup')]
    public function testShortcodeNamesAreText(string $class): void
    {
        $this->assertStringContainsString(
            '<pre><code>q&amp;a &quot;&lt;faq&gt;&quot;</code></pre>',
            $this->renderShortcodeRow($class),
        );
    }

    public function testParameterNamesAreText(): void
    {
        $this->assertStringContainsString(
            '<td>open&lt;&quot;&amp;</td>',
            $this->renderShortcodeRow(ShortcodeWithMarkup::class),
        );
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('shortcodesWithMarkup')]
    public function testShortcodeExamplesShowTheirHtmlAsCode(
        string $class,
    ): void {
        $html = $this->renderShortcodeRow($class);

        $this->assertStringContainsString(
            '<code lang="html">[q&amp;a]&lt;b&gt;Why?&lt;/b&gt;[/q&amp;a]</code>',
            $html,
        );
        $this->assertStringContainsString(
            '<code lang="html">[q&amp;a title=&quot;Q&amp;A&quot; /]</code>',
            $html,
        );
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('shortcodesWithMarkup')]
    public function testShortcodeDescriptionsKeepAllowedHtmlButNoScripts(
        string $class,
    ): void {
        $html = $this->renderShortcodeRow($class);

        $this->assertStringContainsString('Lists <em>questions</em>.', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function testParameterDescriptionsKeepAllowedHtmlButNoScripts(): void
    {
        $html = $this->renderShortcodeRow(ShortcodeWithMarkup::class);

        $this->assertStringContainsString(
            '<td>Opens the <strong>first</strong> answer.',
            $html,
        );
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function testGenericContentKeepsAllowedHtmlButNoScripts(): void
    {
        $html = $this->renderGeneric(
            new DocumentationSection(
                'Title',
                '<p>See <a href="https://example.org/">the docs</a>.</p>' .
                    '<script>alert("generic")</script>',
            ),
        );

        $this->assertStringContainsString(
            '<p>See <a href="https://example.org/">the docs</a>.</p>',
            $html,
        );
        $this->assertStringNotContainsString('<script>', $html);
    }

    /**
     * The Markdown renderer escapes raw HTML itself; wp_kses_post() keeps its
     * entities as they are.
     */
    public function testMarkdownCodeIsNotEncodedTwice(): void
    {
        $html = $this->renderGeneric(
            new DocumentationSection(
                'Title',
                "**Bold**\n\n```\n<b>x</b>\n```\n",
                markdown: true,
            ),
        );

        $this->assertStringContainsString('<strong>Bold</strong>', $html);
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('&amp;lt;', $html);
    }

    public function testGenericAnchorIsEscapedForItsAttribute(): void
    {
        $html = $this->renderGeneric(
            new DocumentationSection('Title', '', 'a" onclick="alert(1)'),
        );

        $this->assertStringContainsString(
            'id="a&quot; onclick=&quot;alert(1)"',
            $html,
        );
    }

    public function testIconNamesAreEscapedInsideTheValueAttribute(): void
    {
        $section = new IconsWithUnusualNames();
        $html = $this->capture(
            static fn() => $section->render(new AdminPage('ghwp-test')),
        );

        $this->assertStringContainsString(
            'value="social/x&quot; autofocus onfocus=&quot;alert(1)"',
            $html,
        );
        $this->assertStringNotContainsString('onfocus="', $html);
    }

    private function renderPage(): string
    {
        $this->buildAdminMenu();

        return $this->renderAdminPage('themes.php', 'ghwp-test');
    }

    /**
     * @param class-string $class
     */
    private function renderShortcodeRow(string $class): string
    {
        $doc = AttributeReader::getShortcodeDocumentation($class);
        $this->assertNotNull($doc);

        return $this->capture(
            static fn() => (new Shortcodes())->renderRow($doc),
        );
    }

    private function renderGeneric(DocumentationSection $docs): string
    {
        $section = new Generic($docs);

        return $this->capture(
            static fn() => $section->render(new AdminPage('ghwp-test')),
        );
    }
}
