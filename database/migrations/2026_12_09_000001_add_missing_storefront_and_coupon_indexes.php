<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->index(['is_active', 'deleted_at', 'sort_order'], 'idx_categories_active_sort');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->index(['is_active', 'deleted_at', 'price'], 'idx_products_active_price');
            $table->index(['is_active', 'deleted_at', 'discount_percent'], 'idx_products_active_discount');
            $table->index('name', 'idx_products_name');
        });

        Schema::table('coupons', function (Blueprint $table): void {
            $table->index(['is_active', 'deleted_at', 'ends_at'], 'idx_coupons_active_schedule');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table): void {
            $table->dropIndex('idx_coupons_active_schedule');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('idx_products_name');
            $table->dropIndex('idx_products_active_discount');
            $table->dropIndex('idx_products_active_price');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex('idx_categories_active_sort');
        });
    }
};
