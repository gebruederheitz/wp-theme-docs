<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Traits\WithDocumentationSection;

#[DocumentationSection(
    title: 'Legacy module',
    description: 'Registered through the deprecated trait.',
)]
class LegacyTraitModule
{
    use WithDocumentationSection; // @phpstan-ignore traitUse.deprecatedTrait (keeps the backwards-compatible trait path covered)
}
