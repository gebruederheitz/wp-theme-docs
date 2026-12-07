<?php

/**
 * Stand-ins for the WordPress functions that src/ and templates/ call. They
 * delegate to WpEnv, which tests reset, configure and inspect.
 *
 * Only add what the package actually calls; the real signatures come from
 * the WordPress stubs phpstan uses.
 */

declare(strict_types=1);

use Gebruederheitz\Wordpress\AdminPage\Tests\Support\WpEnv;

if (!function_exists('add_filter')) {
    function add_filter(
        string $hook,
        callable $callback,
        int $priority = 10,
        int $acceptedArgs = 1,
    ): bool {
        WpEnv::addFilter($hook, $callback, $priority, $acceptedArgs);

        return true;
    }
}

if (!function_exists('add_action')) {
    function add_action(
        string $hook,
        callable $callback,
        int $priority = 10,
        int $acceptedArgs = 1,
    ): bool {
        WpEnv::addFilter($hook, $callback, $priority, $acceptedArgs);

        return true;
    }
}

if (!function_exists('apply_filters')) {
    function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
    {
        return WpEnv::applyFilters($hook, $value, $args);
    }
}

if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string
    {
        WpEnv::record('__', [$text, $domain]);

        return $text;
    }
}

if (!function_exists('add_submenu_page')) {
    function add_submenu_page(
        string $parentSlug,
        string $pageTitle,
        string $menuTitle,
        string $capability,
        string $menuSlug,
        callable|string $callback = '',
        int|float|null $position = null,
    ): string|false {
        WpEnv::record('add_submenu_page', func_get_args());

        return 'admin_page_' . $menuSlug;
    }
}

if (!function_exists('locate_template')) {
    /**
     * Resolves only the theme templates a test registered in
     * WpEnv::$themeTemplates; never loads them.
     *
     * @param string|array<string> $templateNames
     */
    function locate_template(
        string|array $templateNames,
        bool $load = false,
        bool $loadOnce = true,
        array $args = [],
    ): string {
        foreach ((array) $templateNames as $name) {
            if ($name !== '' && isset(WpEnv::$themeTemplates[$name])) {
                return WpEnv::$themeTemplates[$name];
            }
        }

        return '';
    }
}

if (!function_exists('load_template')) {
    /**
     * Includes the file like WordPress does: in function scope, with $args
     * available to the template.
     *
     * @param array<int|string, mixed> $args
     */
    function load_template(
        string $_template_file,
        bool $load_once = true,
        array $args = [],
    ): void {
        WpEnv::record('load_template', [$_template_file, $load_once, $args]);

        if ($load_once) {
            require_once $_template_file;
        } else {
            require $_template_file;
        }
    }
}

if (!function_exists('get_template_part')) {
    /**
     * @param array<int|string, mixed> $args
     */
    function get_template_part(
        string $slug,
        ?string $name = null,
        array $args = [],
    ): ?bool {
        WpEnv::record('get_template_part', [$slug, $name, $args]);

        $file =
            WpEnv::$themeDir . '/' . $slug . ($name ? "-$name" : '') . '.php';
        if (!is_file($file)) {
            return false;
        }

        load_template($file, false, $args);

        return null;
    }
}

if (!function_exists('get_theme_file_path')) {
    function get_theme_file_path(string $file = ''): string
    {
        $file = ltrim($file, '/');

        return $file === '' ? WpEnv::$themeDir : WpEnv::$themeDir . '/' . $file;
    }
}
