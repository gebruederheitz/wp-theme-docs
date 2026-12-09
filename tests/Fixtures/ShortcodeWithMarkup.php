<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;

/**
 * Plain-text values with characters that break markup, descriptions with
 * allowed and disallowed HTML, and an example containing HTML.
 */
#[ShortcodeDocumentation(
    shortcode: 'q&a "<faq>"',
    description: 'Lists <em>questions</em>.<script>alert("description")</script>',
    parameters: [
        'open<"&' =>
            'Opens the <strong>first</strong> answer.<script>alert("parameter")</script>',
    ],
    examples: ['[q&a]<b>Why?</b>[/q&a]', '[q&a title="Q&amp;A" /]'],
)]
class ShortcodeWithMarkup {}
