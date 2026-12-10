<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Integration;

use Gebruederheitz\Wordpress\AdminPage\AdminPage;
use Gebruederheitz\Wordpress\AdminPage\Documentation\DocumentationMenu;
use Gebruederheitz\Wordpress\AdminPage\Tests\Integration\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Pages join WordPress's admin menu through admin_menu and are rendered
 * through the hook WordPress gives them.
 */
class AdminMenuTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function menuLocations(): array
    {
        return [
            'Appearance' => ['themes.php'],
            'Tools' => ['tools.php'],
        ];
    }

    #[DataProvider('menuLocations')]
    public function testAddsThePageToItsMenuAndRendersItThere(
        string $parentSlug,
    ): void {
        AdminPage::factory('ghwp-test', 'Test Page', $parentSlug, 'Test Menu');

        $this->buildAdminMenu();

        $this->assertContains(
            ['Test Menu', 'edit_posts', 'ghwp-test', 'Test Menu'],
            $this->submenu($parentSlug),
        );
        $this->assertStringEndsWith(
            "/wp-admin/$parentSlug?page=ghwp-test",
            menu_page_url('ghwp-test', false),
        );
        $this->assertStringContainsString(
            '<h1 class="ghwp-docs-title">Test Page</h1>',
            $this->renderAdminPage($parentSlug, 'ghwp-test'),
        );
    }

    public function testUsersWhoCannotEditPostsDontGetThePage(): void
    {
        new AdminPage('ghwp-test', 'Test Page');
        $subscriber = wp_insert_user([
            'user_login' => 'subscriber',
            'user_pass' => wp_generate_password(),
            'role' => 'subscriber',
        ]);
        $this->assertIsInt($subscriber);

        wp_set_current_user($subscriber);
        do_action('admin_menu');

        $this->assertNotContains(
            'ghwp-test',
            array_column($this->submenu('themes.php'), 2),
        );
        $this->assertTrue(
            $this->globalArray('_wp_submenu_nopriv', 'themes.php')['ghwp-test'],
        );
    }

    /**
     * DocumentationMenu inherits AdminPage's admin_menu callback (and used to
     * add it a second time, #11). WordPress keys callbacks by object and
     * method, so it is stored once and the page is added and rendered once.
     */
    public function testDocumentationMenuIsAddedAndRenderedOnce(): void
    {
        $menu = $this->themeHelpPage();
        $this->assertSame(10, has_action('admin_menu', [$menu, 'onAdminMenu']));

        $this->buildAdminMenu();

        $this->assertSame(
            [DocumentationMenu::MENU_SLUG],
            array_values(
                array_filter(
                    array_column($this->submenu('themes.php'), 2),
                    static fn(string $slug) => $slug ===
                        DocumentationMenu::MENU_SLUG,
                ),
            ),
        );
        $this->assertSame(
            1,
            substr_count(
                $this->renderAdminPage(
                    'themes.php',
                    DocumentationMenu::MENU_SLUG,
                ),
                '<h1 class="ghwp-docs-title">',
            ),
        );
    }

    /**
     * The entries WordPress added to the submenu of $parentSlug.
     *
     * @return array<mixed>
     */
    private function submenu(string $parentSlug): array
    {
        return $this->globalArray('submenu', $parentSlug);
    }

    /**
     * An array in a WordPress global, by global name and key; empty if
     * either isn't set.
     *
     * @return array<mixed>
     */
    private function globalArray(string $global, string $key): array
    {
        // WordPress leaves the menu globals unset for a user who gets no menu.
        $array = $GLOBALS[$global] ?? [];
        $this->assertIsArray($array);
        $value = $array[$key] ?? [];
        $this->assertIsArray($value);

        return $value;
    }
}
