<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Support;

use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        WpEnv::reset();
    }

    protected function fixture(string $relativePath): string
    {
        return dirname(__DIR__) . '/Fixtures/' . ltrim($relativePath, '/');
    }

    /**
     * Captures what a callback echoes, e.g. a template being rendered.
     */
    protected function capture(callable $render): string
    {
        ob_start();
        try {
            $render();
        } finally {
            $output = (string) ob_get_clean();
        }

        return $output;
    }
}
