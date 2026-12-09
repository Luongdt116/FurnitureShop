<?php

namespace App\Support;

final class SqlLike
{
    public static function escape(string $value, string $escapeChar = '\\'): string
    {
        return str_replace(
            [$escapeChar, '%', '_'],
            [$escapeChar.$escapeChar, $escapeChar.'%', $escapeChar.'_'],
            $value
        );
    }

    public static function contains(string $value, string $escapeChar = '\\'): string
    {
        return '%'.self::escape(trim($value), $escapeChar).'%';
    }

    public static function prefix(string $value, string $escapeChar = '\\'): string
    {
        return self::escape(trim($value), $escapeChar).'%';
    }
}
