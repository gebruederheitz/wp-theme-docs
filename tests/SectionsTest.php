<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Icons;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Helper\AttributeReader;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithoutParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\StaticSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Support\TestCase;
use Gebruederheitz\Wordpress\AdminPage\Tests\Support\WpEnv;
use PHPUnit\Framework\Attributes\DataProvider;

class SectionsTest extends TestCase
{
    public function testSectionRendersItsDefaultPartialWithPageAndSection(): void
    {
        $page = new AdminPage('extras', 'My Page');
        $section = new StaticSection('Static');

        $html = $this->capture(fn() => $section->render($page));

        $this->assertSame(
            '<p class="default-partial">Static on My Page</p>',
            trim($html),
        );
        $this->assertSame(
            [$page, $section],
            WpEnv::callsTo('load_template')[0][2],
        );
    }

    public function testThemeOverrideReplacesTheDefaultPartial(): void
    {
        WpEnv::$themeTemplates[
            'template-parts/meta/docs/static-section.php'
        ] = $this->fixture('theme/template-parts/meta/docs/static-section.php');
        $section = new StaticSection(
            'Static',
            'template-parts/meta/docs/static-section.php',
        );

        $html = $this->capture(
            fn() => $section->render(new AdminPage('extras')),
        );

        $this->assertSame('<p class="theme-override">Static</p>', trim($html));
    }

    public function testOnPageSectionsAppendsTheSection(): void
    {
        $existing = new StaticSection('Existing');
        $section = new StaticSection('New');

        $this->assertSame(
            [$existing, $section],
            $section->onPageSections([$existing]),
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

    public function testGenericSectionRendersHtmlDescriptionAsIs(): void
    {
        $section = new Generic(
            new DocumentationSection('Title', '<p>Some <em>HTML</em>.</p>'),
        );

        $this->assertSame('Title', $section->getTitle());
        $this->assertSame(
            '<p>Some <em>HTML</em>.</p>',
            $section->renderContent(),
        );
        $this->assertSame('', $section->renderAnchor());
    }

    public function testGenericSectionRendersMarkdownWhenEnabled(): void
    {
        $section = new Generic(
            new DocumentationSection(
                'Title',
                'Some **bold** text.',
                markdown: true,
            ),
        );

        $this->assertStringContainsString(
            '<strong>bold</strong>',
            $section->renderContent(),
        );
    }

    public function testGenericSectionWithEmptyDescriptionRendersNothing(): void
    {
        $section = new Generic(new DocumentationSection('Title', ''));

        $this->assertSame('', $section->renderContent());
    }

    public function testGenericSectionRendersAnchorAndContentThroughItsTemplate(): void
    {
        $section = new Generic(
            new DocumentationSection('Title', '<p>Body</p>', 'my-anchor'),
        );

        $html = $this->capture(
            fn() => $section->render(new AdminPage('extras')),
        );

        $this->assertStringContainsString(
            '<a href="#" class="ghwp-invisible-anchor" id="my-anchor"></a>',
            $html,
        );
        $this->assertStringContainsString(
            '<div class="section-content">',
            $html,
        );
        $this->assertStringContainsString('<p>Body</p>', $html);
    }

    public function testShortcodesSectionListsRegisteredShortcodesSortedByClass(): void
    {
        ShortcodeDocumentation::register(ShortcodeWithoutParameters::class);
        ShortcodeDocumentation::register(ShortcodeWithParameters::class);

        $docs = (new Shortcodes())->getDocumentedShortcodes();

        // Sorted by class name, not registration order:
        // ShortcodeWithParameters < ShortcodeWithoutParameters.
        $this->assertSame(
            ['with-parameters', 'without-parameters'],
            array_map(fn($doc) => $doc?->shortcode, $docs),
        );
    }

    public function testShortcodesSectionRendersATableRowPerShortcode(): void
    {
        ShortcodeDocumentation::register(ShortcodeWithParameters::class);
        ShortcodeDocumentation::register(ShortcodeWithoutParameters::class);
        $page = new AdminPage('extras');

        $html = $this->capture(fn() => (new Shortcodes())->render($page));

        $this->assertStringContainsString(
            '<pre><code>with-parameters</code></pre>',
            $html,
        );
        $this->assertStringContainsString(
            '<pre><code>without-parameters</code></pre>',
            $html,
        );
        $this->assertStringContainsString('<td>size</td>', $html);
        $this->assertStringContainsString('<td>The image size.</td>', $html);
        $this->assertStringContainsString('rowspan="2"', $html);
        $this->assertStringContainsString(
            '<code lang="html">[with-parameters id=2 size=large /]</code>',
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
            'without parameters' => [ShortcodeWithoutParameters::class],
        ];
    }

    /**
     * @param class-string $shortcodeClass
     */
    #[DataProvider('documentedShortcodes')]
    public function testShortcodeRowClosesEveryTagItOpens(
        string $shortcodeClass,
    ): void {
        $doc = AttributeReader::getShortcodeDocumentation($shortcodeClass);
        $this->assertNotNull($doc);

        $html = $this->capture(fn() => (new Shortcodes())->renderRow($doc));

        foreach (['tr', 'td'] as $tag) {
            $this->assertSame(
                preg_match_all("~<$tag\\b~", $html),
                preg_match_all("~</$tag>~", $html),
                "Unbalanced <$tag> in:\n$html",
            );
        }
    }

    public function testIconsSectionListsSvgPartialsRecursively(): void
    {
        WpEnv::$themeDir = $this->fixture('theme');
        $icons = new Icons();

        $list = $icons->getIconList();
        sort($list);

        $this->assertSame(['arrow-right', 'social/facebook'], $list);
    }

    public function testIconsSectionHonoursACustomIconsPath(): void
    {
        WpEnv::$themeDir = $this->fixture('theme');
        $icons = new Icons();
        $icons->setIconsPath('/template-parts/svg/social/');

        $this->assertSame(['facebook'], $icons->getIconList());
    }

    public function testIconPrettyNameUsesTheLastPathSegment(): void
    {
        $icons = new Icons();

        $this->assertSame(
            'Arrow Right',
            $icons->getIconPrettyName('arrow-right'),
        );
        $this->assertSame(
            'Facebook',
            $icons->getIconPrettyName('social/facebook'),
        );
    }

    public function testIconsSectionRendersEachPartialAsPreview(): void
    {
        WpEnv::$themeDir = $this->fixture('theme');
        $page = new AdminPage('extras');

        $html = $this->capture(fn() => (new Icons())->render($page));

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
}
