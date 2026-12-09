<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Helper\AttributeReader;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithoutParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithParameters;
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
        ShortcodeDocumentation::register(\stdClass::class);
        ShortcodeDocumentation::register(ShortcodeWithParameters::class);

        $this->assertSame(
            ['with-parameters'],
            array_map(
                fn($doc) => $doc->shortcode,
                (new Shortcodes())->getDocumentedShortcodes(),
            ),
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
