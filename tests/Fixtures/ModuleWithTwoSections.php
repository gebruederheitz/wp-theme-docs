<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\DocumentationSection;

#[DocumentationSection(
    title: 'Markdown section',
    description: 'Some **bold** text.',
    anchor: 'markdown-section',
    markdown: true,
)]
#[DocumentationSection(
    title: 'HTML section',
    description: '<p>Some <em>HTML</em>.</p>',
)]
class ModuleWithTwoSections {}
