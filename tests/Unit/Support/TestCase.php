<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support;

use Gebruederheitz\Wordpress\AdminPage\Helper\WordPress;
use PHPUnit\Framework\TestCase as BaseTestCase;

/**
 * Gives every test a fresh WordPress double in place of the wrapper's shared
 * instance.
 */
abstract class TestCase extends BaseTestCase
{
    protected WordPressDouble $wp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wp = new WordPressDouble();
        WordPress::replaceInstance($this->wp);
    }

    protected function tearDown(): void
    {
        WordPress::resetInstance();
        parent::tearDown();
    }

    protected function fixture(string $relativePath): string
    {
        return dirname(__DIR__, 2) . '/Fixtures/' . ltrim($relativePath, '/');
    }
}
