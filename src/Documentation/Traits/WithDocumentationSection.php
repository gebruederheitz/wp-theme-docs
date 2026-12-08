<?php

namespace Gebruederheitz\Wordpress\AdminPage\Documentation\Traits;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Helper\WordPress;

/**
 * @deprecated
 *   Register the attribute through itself instead: ```DocumentationSection::register($this)```
 */
trait WithDocumentationSection
{
    public static function addDocumentation(): void
    {
        WordPress::getInstance()->addFilter(
            AdminPage::HOOK_DOC_SECTIONS,
            fn($classes) => [...$classes, static::class],
        );
    }
}
