<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;

/**
 * ShortcodeWithMarkup without parameters: the row template renders the
 * description and examples of such shortcodes in a branch of its own.
 */
#[ShortcodeDocumentation(
    shortcode: ShortcodeWithMarkup::SHORTCODE,
    description: ShortcodeWithMarkup::DESCRIPTION,
    examples: ShortcodeWithMarkup::EXAMPLES,
)]
class ShortcodeWithMarkupWithoutParameters {}
