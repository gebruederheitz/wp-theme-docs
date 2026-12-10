<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Traits\WithShortcodeDocumentation;

#[ShortcodeDocumentation(
    shortcode: 'legacy',
    description: 'Registered through the deprecated trait.',
)]
class LegacyTraitShortcode
{
    use WithShortcodeDocumentation; // @phpstan-ignore traitUse.deprecatedTrait (keeps the backwards-compatible trait path covered)
}
