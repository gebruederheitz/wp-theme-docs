<?php

namespace Gebruederheitz\Wordpress\AdminPage\Helper;

use Gebruederheitz\SimpleSingleton\Singleton;

/**
 * The library's only way into WordPress: one method per WordPress function
 * the classes in src/ call, each delegating 1:1 without any logic of its own.
 * Unit tests replace the shared instance with a test double
 * (WordPress::replaceInstance()). Templates call WordPress directly.
 *
 * Only the parameters the library passes are exposed. When library code
 * needs another WordPress function or parameter, add it here and to the
 * test double.
 *
 * @internal Not part of the package's public API; may change in any release.
 */
class WordPress extends Singleton
{
    /**
     * @see add_action()
     */
    public function addAction(string $hookName, callable $callback): bool
    {
        return add_action($hookName, $callback);
    }

    /**
     * @see add_filter()
     */
    public function addFilter(string $hookName, callable $callback): bool
    {
        return add_filter($hookName, $callback);
    }

    /**
     * @see apply_filters()
     *
     * @param non-empty-string $hookName
     */
    public function applyFilters(
        string $hookName,
        mixed $value,
        mixed ...$args,
    ): mixed {
        return apply_filters($hookName, $value, ...$args);
    }

    /**
     * @see __()
     *
     * @return string The translation, as filtered by `gettext` hooks.
     */
    public function translate(string $text, string $domain = 'default'): mixed
    {
        return __($text, $domain);
    }

    /**
     * @see esc_attr()
     */
    public function escAttr(string $text): string
    {
        return esc_attr($text);
    }

    /**
     * @see add_submenu_page()
     */
    public function addSubmenuPage(
        string $parentSlug,
        string $pageTitle,
        string $menuTitle,
        string $capability,
        string $menuSlug,
        callable $callback,
    ): string|false {
        return add_submenu_page(
            $parentSlug,
            $pageTitle,
            $menuTitle,
            $capability,
            $menuSlug,
            $callback,
        );
    }

    /**
     * @see locate_template()
     */
    public function locateTemplate(string $templateName): string
    {
        return locate_template($templateName);
    }

    /**
     * @see load_template()
     *
     * @param array<mixed> $args
     */
    public function loadTemplate(
        string $templateFile,
        bool $loadOnce = true,
        array $args = [],
    ): void {
        load_template($templateFile, $loadOnce, $args);
    }

    /**
     * @see get_theme_file_path()
     *
     * @return string The path, as filtered by `theme_file_path`.
     */
    public function getThemeFilePath(): mixed
    {
        return get_theme_file_path();
    }
}
