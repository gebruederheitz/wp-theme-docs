<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Helper\AttributeReader;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\LegacyTraitModule;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\LegacyTraitShortcode;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithTwoSections;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithoutParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\UndocumentedClass;
use Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class AttributeRegistrationTest extends TestCase
{
    public function testHookNamesArePublicApi(): void
    {
        $this->assertSame(
            'ghwp_filter_documentation_sections',
            AdminPage::HOOK_DOC_SECTIONS,
        );
        $this->assertSame(
            'ghwp_filter_documented_shortcodes',
            Shortcodes::HOOK_SHORTCODE_DOCS,
        );
    }

    /**
     * @return array<string, array{0: callable(): void, 1: string, 2: class-string}>
     */
    public static function registrations(): array
    {
        return [
            'shortcode by instance' => [
                fn() => ShortcodeDocumentation::register(
                    new ShortcodeWithParameters(),
                ),
                Shortcodes::HOOK_SHORTCODE_DOCS,
                ShortcodeWithParameters::class,
            ],
            'shortcode by class name' => [
                fn() => ShortcodeDocumentation::register(
                    ShortcodeWithParameters::class,
                ),
                Shortcodes::HOOK_SHORTCODE_DOCS,
                ShortcodeWithParameters::class,
            ],
            'shortcode by deprecated trait' => [
                fn() => LegacyTraitShortcode::addDocumentation(),
                Shortcodes::HOOK_SHORTCODE_DOCS,
                LegacyTraitShortcode::class,
            ],
            'section by instance' => [
                fn() => DocumentationSection::register(
                    new ModuleWithTwoSections(),
                ),
                AdminPage::HOOK_DOC_SECTIONS,
                ModuleWithTwoSections::class,
            ],
            'section by class name' => [
                fn() => DocumentationSection::register(
                    ModuleWithTwoSections::class,
                ),
                AdminPage::HOOK_DOC_SECTIONS,
                ModuleWithTwoSections::class,
            ],
            'section by deprecated trait' => [
                fn() => LegacyTraitModule::addDocumentation(),
                AdminPage::HOOK_DOC_SECTIONS,
                LegacyTraitModule::class,
            ],
        ];
    }

    /**
     * @param callable(): void $register
     */
    #[DataProvider('registrations')]
    public function testRegistrationAddsTheClassNameToTheHook(
        callable $register,
        string $hook,
        string $expectedClass,
    ): void {
        $register();

        $this->assertSame([$expectedClass], $this->wp->applyFilters($hook, []));
    }

    public function testRegistrationsAccumulate(): void
    {
        ShortcodeDocumentation::register(ShortcodeWithParameters::class);
        ShortcodeDocumentation::register(ShortcodeWithoutParameters::class);

        $this->assertSame(
            [ShortcodeWithParameters::class, ShortcodeWithoutParameters::class],
            $this->wp->applyFilters(Shortcodes::HOOK_SHORTCODE_DOCS, []),
        );
    }

    public function testReadsTheShortcodeAttribute(): void
    {
        $doc = AttributeReader::getShortcodeDocumentation(
            ShortcodeWithParameters::class,
        );

        $this->assertInstanceOf(ShortcodeDocumentation::class, $doc);
        $this->assertSame('with-parameters', $doc->shortcode);
        $this->assertSame('Renders a post.', $doc->description);
        $this->assertSame(
            ['id' => 'The post ID.', 'size' => 'The image size.'],
            $doc->parameters,
        );
        $this->assertCount(2, $doc->examples);
        $this->assertTrue($doc->hasParameters());
    }

    public function testShortcodeParametersAndExamplesAreOptional(): void
    {
        $doc = AttributeReader::getShortcodeDocumentation(
            ShortcodeWithoutParameters::class,
        );

        $this->assertNotNull($doc);
        $this->assertSame([], $doc->parameters);
        $this->assertSame([], $doc->examples);
        $this->assertFalse($doc->hasParameters());
    }

    public function testInstanceReaderReadsTheShortcodeAttribute(): void
    {
        $reader = new AttributeReader(ShortcodeWithParameters::class);

        $this->assertSame(
            'with-parameters',
            $reader->getShortcodeDocumentationReader()?->shortcode,
        );
    }

    public function testClassesWithoutAttributesYieldNothing(): void
    {
        $this->assertNull(
            AttributeReader::getShortcodeDocumentation(
                UndocumentedClass::class,
            ),
        );
        $this->assertNull(
            (new AttributeReader(
                UndocumentedClass::class,
            ))->getShortcodeDocumentationReader(),
        );
        $this->assertSame(
            [],
            AttributeReader::getDocumentationSections(UndocumentedClass::class),
        );
    }

    public function testReadsRepeatedDocumentationSectionsInDeclarationOrder(): void
    {
        $sections = AttributeReader::getDocumentationSections(
            ModuleWithTwoSections::class,
        );

        $this->assertContainsOnlyInstancesOf(
            DocumentationSection::class,
            $sections,
        );
        $this->assertSame(
            ['Markdown section', 'HTML section'],
            array_map(fn($section) => $section->title, $sections),
        );
        $this->assertSame('markdown-section', $sections[0]->anchor);
        $this->assertTrue($sections[0]->markdown);
        $this->assertNull($sections[1]->anchor);
        $this->assertFalse($sections[1]->markdown);
    }
}
