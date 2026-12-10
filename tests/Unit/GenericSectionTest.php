<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Generic;
use Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support\TestCase;

class GenericSectionTest extends TestCase
{
    public function testTakesItsTitleFromTheAttribute(): void
    {
        $section = new Generic(new DocumentationSection('Title', ''));

        $this->assertSame('Title', $section->getTitle());
    }

    public function testOutputsTheDescriptionAsHtmlByDefault(): void
    {
        $section = new Generic(
            new DocumentationSection('Title', 'Some **bold** <em>HTML</em>.'),
        );

        $this->assertSame(
            'Some **bold** <em>HTML</em>.',
            $section->renderContent(),
        );
    }

    public function testRendersTheDescriptionAsMarkdownWhenEnabled(): void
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

    public function testSanitisesHtmlInMarkdownDescriptions(): void
    {
        $section = new Generic(
            new DocumentationSection(
                'Title',
                '**bold** <script>alert(1)</script>',
                markdown: true,
            ),
        );

        $content = $section->renderContent();

        $this->assertStringContainsString('<strong>bold</strong>', $content);
        $this->assertStringNotContainsString('<script>', $content);
    }

    public function testEmptyDescriptionRendersNothing(): void
    {
        $section = new Generic(
            new DocumentationSection('Title', '', markdown: true),
        );

        $this->assertSame('', $section->renderContent());
    }

    public function testRendersAnAnchorOnlyWhenOneIsSet(): void
    {
        $withAnchor = new Generic(
            new DocumentationSection('Title', '', 'my-anchor'),
        );
        $withoutAnchor = new Generic(new DocumentationSection('Title', ''));

        $this->assertSame(
            '<a href="#" class="ghwp-invisible-anchor" id="my-anchor"></a>',
            $withAnchor->renderAnchor(),
        );
        $this->assertSame('', $withoutAnchor->renderAnchor());
    }

    public function testEscapesTheAnchorForTheIdAttribute(): void
    {
        $section = new Generic(
            new DocumentationSection('Title', '', 'a" onclick="x'),
        );

        $this->assertSame(
            '<a href="#" class="ghwp-invisible-anchor" id="a&quot; onclick=&quot;x"></a>',
            $section->renderAnchor(),
        );
        $this->assertSame([['a" onclick="x']], $this->wp->callsTo('escAttr'));
    }
}
