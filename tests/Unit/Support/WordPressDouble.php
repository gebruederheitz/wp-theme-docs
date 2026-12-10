<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Unit\Support;

use Gebruederheitz\Wordpress\AdminPage\Helper\WordPress;

/**
 * Test double of the WordPress wrapper: records every call and never touches
 * WordPress. Filters chain in registration order, passing the value and any
 * further arguments to every callback (no priorities, no accepted_args). Actions are recorded but never run: tests
 * call the registered handler themselves.
 */
class WordPressDouble extends WordPress
{
    /**
     * What locateTemplate() finds in the "theme", by template name.
     *
     * @var array<string, string>
     */
    public array $themeTemplates = [];

    /**
     * What translate() returns, by text domain and text. Untranslated texts
     * are returned as they are.
     *
     * @var array<string, array<string, string>>
     */
    public array $translations = [];

    public string $themeDir = '/theme';

    /** @var list<array{string, list<mixed>}> */
    private array $calls = [];

    /** @var array<string, list<callable>> */
    private array $filters = [];

    /** @var array<string, list<callable>> */
    private array $actions = [];

    public function __construct() {}

    /**
     * The arguments of every call to $method, in call order.
     *
     * @return list<list<mixed>>
     */
    public function callsTo(string $method): array
    {
        return array_values(
            array_map(
                fn(array $call) => $call[1],
                array_filter(
                    $this->calls,
                    fn(array $call) => $call[0] === $method,
                ),
            ),
        );
    }

    /**
     * @return list<callable>
     */
    public function actionsFor(string $hookName): array
    {
        return $this->actions[$hookName] ?? [];
    }

    public function addAction(string $hookName, callable $callback): bool
    {
        $this->record(__FUNCTION__, func_get_args());
        $this->actions[$hookName][] = $callback;

        return true;
    }

    public function addFilter(string $hookName, callable $callback): bool
    {
        $this->record(__FUNCTION__, func_get_args());
        $this->filters[$hookName][] = $callback;

        return true;
    }

    public function applyFilters(
        string $hookName,
        mixed $value,
        mixed ...$args,
    ): mixed {
        $this->record(__FUNCTION__, func_get_args());
        foreach ($this->filters[$hookName] ?? [] as $callback) {
            $value = $callback($value, ...$args);
        }

        return $value;
    }

    public function translate(string $text, string $domain = 'default'): mixed
    {
        $this->record(__FUNCTION__, func_get_args());

        return $this->translations[$domain][$text] ?? $text;
    }

    /**
     * Encodes like esc_attr(), which leaves existing entities alone.
     */
    public function escAttr(string $text): string
    {
        $this->record(__FUNCTION__, func_get_args());

        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8', false);
    }

    public function addSubmenuPage(
        string $parentSlug,
        string $pageTitle,
        string $menuTitle,
        string $capability,
        string $menuSlug,
        callable $callback,
    ): string|false {
        $this->record(__FUNCTION__, func_get_args());

        return 'admin_page_' . $menuSlug;
    }

    public function locateTemplate(string $templateName): string
    {
        $this->record(__FUNCTION__, func_get_args());

        return $this->themeTemplates[$templateName] ?? '';
    }

    public function loadTemplate(
        string $templateFile,
        bool $loadOnce = true,
        array $args = [],
    ): void {
        $this->record(__FUNCTION__, func_get_args());
    }

    public function getThemeFilePath(): mixed
    {
        $this->record(__FUNCTION__, func_get_args());

        return $this->themeDir;
    }

    /**
     * @param list<mixed> $args
     */
    private function record(string $method, array $args): void
    {
        $this->calls[] = [$method, $args];
    }
}
