<?php

declare(strict_types=1);

use Gebruederheitz\WpTestSupport\Config;
use Gebruederheitz\WpTestSupport\WordPress as TestWordPress;

require __DIR__ . '/../vendor/autoload.php';

// Only configures WordPress: it is installed and loaded by the first
// integration test. The unit suite never loads it.
TestWordPress::configure(
    new Config(
        themeDirectories: [__DIR__ . '/Fixtures/themes'],
        theme: 'ghwp-fixture-child',
        pluginDirectory: __DIR__ . '/Fixtures/plugins',
        plugins: ['ghwp-fixture/ghwp-fixture.php'],
        admin: true,
    ),
);
