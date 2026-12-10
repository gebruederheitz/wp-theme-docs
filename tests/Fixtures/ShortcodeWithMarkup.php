<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Attributes\ShortcodeDocumentation;

/**
 * Plain-text values with characters that break markup, descriptions with
 * allowed and disallowed HTML, and an example containing HTML.
 */
#[ShortcodeDocumentation(
    shortcode: self::SHORTCODE,
    description: self::DESCRIPTION,
    parameters: [
        'open<"&' =>
            'Opens the <strong>first</strong> answer.<script>alert("parameter")</script>',
    ],
    examples: self::EXAMPLES,
)]
class ShortcodeWithMarkup
{
    public const SHORTCODE = 'q&a "<faq>"';

    public const DESCRIPTION = 'Lists <em>questions</em>.<script>alert("description")</script>';

    public const EXAMPLES = [
        '[q&a]<b>Why?</b>[/q&a]',
        '[q&a title="Q&amp;A" /]',
    ];
}
