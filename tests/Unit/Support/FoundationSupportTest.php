<?php

namespace Tests\Unit\Support;

use App\Support\CacheKeys;
use App\Support\Concerns\WhitelistsQueryParams;
use App\Support\SqlLike;
use PHPUnit\Framework\TestCase;

class FoundationSupportTest extends TestCase
{
    public function test_cache_keys_enforce_versioned_prefix(): void
    {
        $this->assertSame('furnitureshop:v1:categories:menu', CacheKeys::categoriesMenu());
        $this->assertSame('furnitureshop:v1:home:categories', CacheKeys::homeCategories());
        $this->assertSame('furnitureshop:v1:product:detail:sofa-oak', CacheKeys::key('product:detail', 'sofa-oak'));

        foreach (CacheKeys::storefrontKeys() as $key) {
            $this->assertStringStartsWith(CacheKeys::PREFIX, $key);
        }
    }

    public function test_sql_like_escapes_percent_underscore_and_backslash(): void
    {
        $raw = '100% gỗ_sồi\Bắc Âu';

        $this->assertSame('100\\% gỗ\\_sồi\\\\Bắc Âu', SqlLike::escape($raw));
        $this->assertSame('%100\\% gỗ\\_sồi\\\\Bắc Âu%', SqlLike::contains('  '.$raw.'  '));
        $this->assertSame('100\\% gỗ\\_sồi\\\\Bắc Âu%', SqlLike::prefix($raw));
    }

    public function test_whitelists_query_params_rejects_unapproved_sort_filter_and_per_page(): void
    {
        $helper = new class
        {
            use WhitelistsQueryParams;

            public function sort(?string $sort): string
            {
                return $this->whitelistSort($sort, ['newest', 'price-asc', 'price-desc', 'bestseller'], 'newest');
            }

            public function perPage(mixed $perPage): int
            {
                return $this->whitelistPerPage($perPage, [6, 12, 24, 50], 6, 50);
            }

            /**
             * @param  array<string, mixed>  $input
             * @return array<string, mixed>
             */
            public function filters(array $input): array
            {
                return $this->whitelistFilters($input, ['category', 'material', 'min_price', 'max_price']);
            }
        };

        $this->assertSame('price-asc', $helper->sort('price-asc'));
        $this->assertSame('newest', $helper->sort('DROP TABLE products'));
        $this->assertSame(12, $helper->perPage('12'));
        $this->assertSame(6, $helper->perPage('999'));
        $this->assertSame(6, $helper->perPage('-5'));
        $this->assertSame(
            ['category' => 'sofa', 'max_price' => 15000000],
            $helper->filters([
                'category' => '  sofa  ',
                'material' => '   ',
                'max_price' => 15000000,
                'role' => 'admin',
            ])
        );
    }
}
