<?php

namespace App\Support;

final class CacheKeys
{
    public const PREFIX = 'furnitureshop:v1:';

    public const TTL_CATEGORIES_MENU = 600;

    public const TTL_STOREFRONT_HOME = 300;

    public const TTL_ADMIN_DASHBOARD = 300;

    public static function key(string $segment, string|int ...$parts): string
    {
        $normalizedSegment = trim($segment, ':');
        if ($parts === []) {
            return self::PREFIX.$normalizedSegment;
        }

        $suffix = implode(':', array_map(
            static fn (string|int $part): string => trim((string) $part, ':'),
            $parts
        ));

        return self::PREFIX.$normalizedSegment.':'.$suffix;
    }

    public static function categoriesMenu(): string
    {
        return self::key('categories:menu');
    }

    public static function homeCategories(): string
    {
        return self::key('home:categories');
    }

    public static function homeFeatured(): string
    {
        return self::key('home:featured');
    }

    public static function homeBestSellers(): string
    {
        return self::key('home:bestsellers');
    }

    public static function homeFlashSales(): string
    {
        return self::key('home:flash_sales');
    }

    public static function adminDashboardSummary(): string
    {
        return self::key('admin:dashboard:summary');
    }

    /**
     * @return list<string>
     */
    public static function storefrontKeys(): array
    {
        return [
            self::categoriesMenu(),
            self::homeCategories(),
            self::homeFeatured(),
            self::homeBestSellers(),
            self::homeFlashSales(),
        ];
    }
}
