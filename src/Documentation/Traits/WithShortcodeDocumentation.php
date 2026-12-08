<?php

namespace Gebruederheitz\Wordpress\AdminPage\Documentation\Traits;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;
use Gebruederheitz\Wordpress\AdminPage\Helper\WordPress;

/**
 * @deprecated Register the attribute through itself instead:
 *            ```ShortcodeDocumentation::register($this)```
 */
trait WithShortcodeDocumentation
{
    public static function addDocumentation(): void
    {
        WordPress::getInstance()->addFilter(
            Shortcodes::HOOK_SHORTCODE_DOCS,
            fn($classes) => [...$classes, static::class],
        );
    }
}
