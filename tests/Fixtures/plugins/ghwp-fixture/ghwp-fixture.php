<?php
/**
 * Plugin Name: ghwp fixture
 * Description: Registers documented classes the way consuming plugins do, for the integration tests.
 */

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\LegacyTraitModule;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\LegacyTraitShortcode;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithOneSection;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ModuleWithTwoSections;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithoutParameters;
use Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures\ShortcodeWithParameters;

// When the plugin loads, before the theme: through the attributes and through
// the deprecated traits.
DocumentationSection::register(ModuleWithTwoSections::class);
LegacyTraitModule::addDocumentation();
ShortcodeDocumentation::register(ShortcodeWithParameters::class);
LegacyTraitShortcode::addDocumentation();

// On init, after the theme has built its help page.
add_action('init', static function (): void {
    DocumentationSection::register(ModuleWithOneSection::class);
    ShortcodeDocumentation::register(ShortcodeWithoutParameters::class);
});
