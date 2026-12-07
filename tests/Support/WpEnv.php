<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\AdminPage\Tests\Support;

use Closure;

/**
 * In-memory stand-in for the slice of WordPress this package touches. The
 * global functions in wp-functions.php delegate here, so tests can drive and
 * inspect WordPress interactions without a WordPress runtime or database.
 *
 * TestCase::setUp() calls {@see WpEnv::reset()} before every test.
 */
final class WpEnv
{
    /**
     * Actions and filters share one registry, as in WordPress.
     *
     * @var array<string, array<int, array<string, array{callback: callable, acceptedArgs: int}>>>
     *     hook => priority => callback id => callback
     */
    public static array $hooks = [];

    /** @var array<string, string> path relative to the theme => absolute file */
    public static array $themeTemplates = [];

    /** Absolute path of the active theme, without trailing slash. */
    public static string $themeDir = '';

    /** @var array<string, list<array<int, mixed>>> function name => recorded call args */
    public static array $calls = [];

    public static function reset(): void
    {
        self::$hooks = [];
        self::$themeTemplates = [];
        self::$themeDir = '';
        self::$calls = [];
    }

    /**
     * @param array<int, mixed> $args
     */
    public static function record(string $function, array $args): void
    {
        self::$calls[$function][] = $args;
    }

    /**
     * @return list<array<int, mixed>>
     */
    public static function callsTo(string $function): array
    {
        return self::$calls[$function] ?? [];
    }

    public static function addFilter(
        string $hook,
        callable $callback,
        int $priority = 10,
        int $acceptedArgs = 1,
    ): void {
        // Like WordPress, adding the same callback twice at the same priority
        // registers it once.
        self::$hooks[$hook][$priority][self::callbackId($callback)] = [
            'callback' => $callback,
            'acceptedArgs' => $acceptedArgs,
        ];
    }

    public static function hasFilter(string $hook): bool
    {
        return !empty(self::$hooks[$hook]);
    }

    /**
     * @param array<int, mixed> $args
     */
    public static function applyFilters(
        string $hook,
        mixed $value,
        array $args = [],
    ): mixed {
        foreach (self::callbacksFor($hook) as $entry) {
            $value = $entry['callback'](
                ...array_slice([$value, ...$args], 0, $entry['acceptedArgs']),
            );
        }

        return $value;
    }

    /**
     * @param array<int, mixed> $args
     */
    public static function doAction(string $hook, array $args = []): void
    {
        foreach (self::callbacksFor($hook) as $entry) {
            $entry['callback'](
                ...array_slice($args, 0, $entry['acceptedArgs']),
            );
        }
    }

    /**
     * @return list<array{callback: callable, acceptedArgs: int}>
     */
    private static function callbacksFor(string $hook): array
    {
        $byPriority = self::$hooks[$hook] ?? [];
        ksort($byPriority);

        $callbacks = [];
        foreach ($byPriority as $entries) {
            foreach ($entries as $entry) {
                $callbacks[] = $entry;
            }
        }

        return $callbacks;
    }

    private static function callbackId(callable $callback): string
    {
        if (is_string($callback)) {
            return $callback;
        }

        // Object ids are unique among live objects, and the registry keeps
        // every registered callback alive.
        if ($callback instanceof Closure || is_object($callback)) {
            return 'object#' . spl_object_id($callback);
        }

        /** @var array{0: object|string, 1: string} $callback */
        [$target, $method] = $callback;

        return (is_object($target)
            ? 'object#' . spl_object_id($target)
            : $target) .
            '::' .
            $method;
    }
}
