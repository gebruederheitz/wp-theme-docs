<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Helper\AttributeReader;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithOneSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithoutParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\UndocumentedClass;
use Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support\TestCase;

class ShortcodesSectionTest extends TestCase
{
    public function testListsRegisteredShortcodesSortedByClass(): void
    {
        ShortcodeDocumentation::register(ShortcodeWithoutParameters::class);
        ShortcodeDocumentation::register(ShortcodeWithParameters::class);

        $docs = (new Shortcodes())->getDocumentedShortcodes();

        // Sorted by class name, not registration order:
        // ShortcodeWithParameters < ShortcodeWithoutParameters.
        $this->assertSame(
            ['with-parameters', 'without-parameters'],
            array_map(fn($doc) => $doc->shortcode, $docs),
        );
    }

    public function testSkipsRegisteredClassesWithoutTheAttribute(): void
    {
        // Sorted by class name, the skipped classes come first and last,
        // so the list has to be re-indexed.
        ShortcodeDocumentation::register(UndocumentedClass::class);
        ShortcodeDocumentation::register(ShortcodeWithParameters::class);
        ShortcodeDocumentation::register(ModuleWithOneSection::class);

        $docs = (new Shortcodes())->getDocumentedShortcodes();

        $this->assertSame(
            ['with-parameters'],
            array_map(fn($doc) => $doc->shortcode, $docs),
        );
    }

    public function testListsNothingWithoutRegisteredShortcodes(): void
    {
        $this->assertSame([], (new Shortcodes())->getDocumentedShortcodes());
    }

    public function testRendersARowThroughTheRowTemplate(): void
    {
        $doc = AttributeReader::getShortcodeDocumentation(
            ShortcodeWithParameters::class,
        );
        $this->assertNotNull($doc);

        (new Shortcodes())->renderRow($doc);

        [[$template, $loadOnce, $args]] = $this->wp->callsTo('loadTemplate');
        $this->assertIsString($template);
        $this->assertSame(
            realpath(__DIR__ . '/../../templates/shortcode-table-row.php'),
            realpath($template),
        );
        $this->assertFalse($loadOnce);
        $this->assertSame([$doc], $args);
    }
}
