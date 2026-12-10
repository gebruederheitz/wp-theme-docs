<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Helper\AttributeReader;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\PlainTrait;
use Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support\TestCase;
use ReflectionException;
use UnexpectedValueException;

/**
 * Filters return whatever their callbacks make of the value; the library
 * checks the result instead of failing somewhere further down.
 */
class FilterResultTest extends TestCase
{
    public function testRejectsSectionsThatAreNoArray(): void
    {
        $page = new AdminPage('extras');
        $this->wp->addFilter($page->getSectionsHook(), fn() => 'nope');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage(
            'Filter "ghwp_filter_sections_extras" must return an array, got string.',
        );

        $page->getSections();
    }

    public function testRejectsSectionsThatAreNoSections(): void
    {
        $page = new AdminPage('extras');
        $this->wp->addFilter(
            $page->getSectionsHook(),
            fn(array $sections) => [...$sections, new \stdClass()],
        );

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('got an item of type stdClass');

        $page->getSections();
    }

    public function testRejectsPageStylesThatAreNoString(): void
    {
        $page = new AdminPage('extras');
        $this->wp->addFilter(AdminPage::HOOK_PAGE_STYLES, fn() => ['a{}']);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage(
            'Filter "ghwp_filter_documentation_page_styles" must return a string, got array.',
        );

        $page->getPageStyles();
    }

    public function testRejectsClassNamesThatAreNoStrings(): void
    {
        $this->wp->addFilter(
            Shortcodes::HOOK_SHORTCODE_DOCS,
            fn(array $classes) => [...$classes, 42],
        );

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage(
            'Filter "ghwp_filter_documented_shortcodes" must return an array of strings, got an item of type int.',
        );

        (new Shortcodes())->getDocumentedShortcodes();
    }

    public function testStillThrowsAReflectionExceptionForAMissingClass(): void
    {
        $this->wp->addFilter(
            Shortcodes::HOOK_SHORTCODE_DOCS,
            fn(array $classes) => [...$classes, 'NoSuchClass'],
        );

        $this->expectException(ReflectionException::class);
        $this->expectExceptionMessage('Class "NoSuchClass" does not exist');

        (new Shortcodes())->getDocumentedShortcodes();
    }

    public function testReaderAcceptsInterfacesAndTraitsLikeReflection(): void
    {
        $this->assertNull(
            AttributeReader::getShortcodeDocumentation(\Countable::class),
        );
        $this->assertSame(
            [],
            AttributeReader::getDocumentationSections(PlainTrait::class),
        );
    }

    public function testReaderThrowsAReflectionExceptionForAMissingClass(): void
    {
        $this->expectException(ReflectionException::class);

        new AttributeReader('NoSuchClass');
    }
}
