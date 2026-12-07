<?php

/**
 * PHPUnit bootstrap: no WordPress runtime. The functions the package calls
 * are stood in by tests/Support/wp-functions.php (see WpEnv).
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/Support/wp-functions.php';
