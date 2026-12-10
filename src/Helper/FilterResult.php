<?php

namespace Gebruederheitz\Wordpress\AdminPage\Helper;

use UnexpectedValueException;

/**
 * Checks what a WordPress filter returned: filters return mixed, whatever
 * their callbacks make of the value.
 *
 * @internal Not part of the public API.
 */
final class FilterResult
{
    /**
     * @throws UnexpectedValueException If the value isn't a string.
     */
    public static function string(mixed $value, string $hookName): string
    {
        if (!is_string($value)) {
            throw new UnexpectedValueException(
                sprintf(
                    'Filter "%s" must return a string, got %s.',
                    $hookName,
                    get_debug_type($value),
                ),
            );
        }

        return $value;
    }

    /**
     * @return array<string>
     *
     * @throws UnexpectedValueException If the value isn't an array of strings.
     */
    public static function strings(mixed $value, string $hookName): array
    {
        $strings = [];
        foreach (self::array($value, $hookName) as $key => $item) {
            if (!is_string($item)) {
                throw self::unexpected($hookName, 'strings', $item);
            }
            $strings[$key] = $item;
        }

        return $strings;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $type
     *
     * @return array<T>
     *
     * @throws UnexpectedValueException If the value isn't an array of $type.
     */
    public static function instancesOf(
        mixed $value,
        string $hookName,
        string $type,
    ): array {
        $instances = [];
        foreach (self::array($value, $hookName) as $key => $item) {
            if (!($item instanceof $type)) {
                throw self::unexpected($hookName, $type, $item);
            }
            $instances[$key] = $item;
        }

        return $instances;
    }

    /**
     * @return array<mixed>
     */
    private static function array(mixed $value, string $hookName): array
    {
        if (!is_array($value)) {
            throw new UnexpectedValueException(
                sprintf(
                    'Filter "%s" must return an array, got %s.',
                    $hookName,
                    get_debug_type($value),
                ),
            );
        }

        return $value;
    }

    private static function unexpected(
        string $hookName,
        string $expected,
        mixed $item,
    ): UnexpectedValueException {
        return new UnexpectedValueException(
            sprintf(
                'Filter "%s" must return an array of %s, got an item of type %s.',
                $hookName,
                $expected,
                get_debug_type($item),
            ),
        );
    }
}
