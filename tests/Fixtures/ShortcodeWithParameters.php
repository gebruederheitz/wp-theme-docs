<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;

#[ShortcodeDocumentation(
    shortcode: 'with-parameters',
    description: 'Renders a post.',
    parameters: [
        'id' => 'The post ID.',
        'size' => 'The image size.',
    ],
    examples: [
        '[with-parameters id=1 /]',
        '[with-parameters id=2 size=large /]',
    ],
)]
class ShortcodeWithParameters {}
