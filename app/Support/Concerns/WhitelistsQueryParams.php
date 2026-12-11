<?php

namespace App\Support\Concerns;

use App\Support\SqlLike;

trait WhitelistsQueryParams
{
    /**
     * @param  list<string>  $allowedSorts
     */
    protected function whitelistSort(?string $requested, array $allowedSorts, string $default): string
    {
        $candidate = is_string($requested) ? trim($requested) : '';

        return in_array($candidate, $allowedSorts, true) ? $candidate : $default;
    }

    /**
     * @param  list<int>  $allowedPerPage
     */
    protected function whitelistPerPage(
        mixed $requested,
        array $allowedPerPage = [6, 12, 15, 24, 50],
        int $default = 6,
        int $max = 50
    ): int {
        if (! is_numeric($requested)) {
            return min($default, $max);
        }

        $candidate = (int) $requested;
        if ($candidate < 1 || $candidate > $max) {
            return min($default, $max);
        }

        return in_array($candidate, $allowedPerPage, true) ? $candidate : min($default, $max);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $allowedKeys
     * @return array<string, mixed>
     */
    protected function whitelistFilters(array $input, array $allowedKeys): array
    {
        $allowedMap = array_flip($allowedKeys);
        $filtered = [];

        foreach ($input as $key => $value) {
            if (! is_string($key) || ! isset($allowedMap[$key])) {
                continue;
            }

            if (is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed !== '') {
                    $filtered[$key] = $trimmed;
                }

                continue;
            }

            if ($value !== null && $value !== []) {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }

    protected function escapeLike(string $value, string $escapeChar = '\\'): string
    {
        return SqlLike::escape($value, $escapeChar);
    }
}
