<?php

use Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Icons;
use Gebruederheitz\Wordpress\AdminPage\Documentation\Section\Shortcodes;

// The help page as a consuming theme builds it: when WordPress loads the
// theme, after the fixture plugin has registered its documented classes.
// processGenericSections() reads the registered classes right here.
$GLOBALS['ghwp_fixture_help_page'] = new DocumentationMenu(
    [new Shortcodes(), new Icons()],
    processGenericSections: true,
);
