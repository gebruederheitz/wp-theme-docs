<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Fixtures;

use Gebruederheitz\Wordpress\AdminPage\AbstractAdminPageSection;

/**
 * Minimal custom section, the way consumers extend the abstract base.
 */
class StaticSection extends AbstractAdminPageSection
{
    /** Only ever passed to the WordPress double, never loaded. */
    public const DEFAULT_PARTIAL = '/plugin/partials/static-section.php';

    public function __construct(
        private string $title = 'Static section',
        private string $overridePath = '',
    ) {}

    public function getTitle(): string
    {
        return $this->title;
    }

    protected function getDefaultPartial(): string
    {
        return self::DEFAULT_PARTIAL;
    }

    protected function getOverridePath(): string
    {
        return $this->overridePath;
    }
}
