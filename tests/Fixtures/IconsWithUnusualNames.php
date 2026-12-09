<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Icons;

/**
 * Lists an icon partial whose name would break out of value="…", without a
 * file of that name in the fixture theme.
 */
class IconsWithUnusualNames extends Icons
{
    public const NAME = 'social/x" autofocus onfocus="alert(1)';

    public function getIconList(): array
    {
        return [self::NAME];
    }
}
