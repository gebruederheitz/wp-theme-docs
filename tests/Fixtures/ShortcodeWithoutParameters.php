<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;

#[ShortcodeDocumentation(
    shortcode: 'without-parameters',
    description: 'Renders a divider.',
)]
class ShortcodeWithoutParameters {}
