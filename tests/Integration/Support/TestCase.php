<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Integration\Support;

use Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu;
use Gebruederheitz\WpTestSupport\TestCase as WordPressTestCase;

/**
 * Runs against real WordPress with the real wrapper: the fixture child theme
 * (tests/Fixtures/themes) is active and the fixture plugin
 * (tests/Fixtures/plugins) is loaded. wp-test-support puts hooks, the admin
 * menu, the current user and the database back after every test.
 */
abstract class TestCase extends WordPressTestCase
{
    /** The administrator created by the install. */
    protected const ADMINISTRATOR = 1;

    /**
     * The help page the fixture theme builds in its functions.php.
     */
    protected function themeHelpPage(): DocumentationMenu
    {
        $page = $GLOBALS['ghwp_fixture_help_page'] ?? null;
        $this->assertInstanceOf(DocumentationMenu::class, $page);

        return $page;
    }

    /**
     * Fires admin_menu as the administrator, so every page registered on it
     * is added to the menu.
     */
    protected function buildAdminMenu(): void
    {
        wp_set_current_user(self::ADMINISTRATOR);
        do_action('admin_menu');
    }

    /**
     * Renders a registered admin page the way wp-admin/admin.php does: by
     * firing the page's hook.
     */
    protected function renderAdminPage(
        string $parentSlug,
        string $menuSlug,
    ): string {
        $hook = get_plugin_page_hookname($menuSlug, $parentSlug);
        $this->assertNotFalse(
            has_action($hook),
            "Nothing is registered to render $parentSlug?page=$menuSlug.",
        );

        return $this->capture(static fn() => do_action($hook));
    }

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
