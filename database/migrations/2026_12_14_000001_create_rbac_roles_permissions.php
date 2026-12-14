<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('description', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('description', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'role_id']);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
            $table->timestamps();
        });

        $now = now();
        DB::table('roles')->insert([
            ['name' => 'admin', 'description' => 'Quản trị hệ thống', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'customer', 'description' => 'Khách hàng', 'created_at' => $now, 'updated_at' => $now],
        ]);
        $permissions = [
            'dashboard.view', 'reports.view', 'reports.export',
            'products.view', 'products.create', 'products.update', 'products.delete',
            'categories.view', 'categories.create', 'categories.update', 'categories.delete',
            'orders.view', 'orders.update', 'orders.cancel', 'returns.update',
            'vouchers.view', 'vouchers.create', 'vouchers.update', 'vouchers.delete',
            'users.view', 'users.update',
        ];
        foreach ($permissions as $code) {
            DB::table('permissions')->insert(['code' => $code, 'description' => null, 'created_at' => $now, 'updated_at' => $now]);
        }
        $adminId = DB::table('roles')->where('name', 'admin')->value('id');
        $adminPermissions = DB::table('permissions')->pluck('id')->map(fn ($id) => [
            'role_id' => $adminId, 'permission_id' => $id, 'created_at' => $now, 'updated_at' => $now,
        ])->all();
        DB::table('role_permissions')->insert($adminPermissions);

        $customerId = DB::table('roles')->where('name', 'customer')->value('id');
        $customerCodes = ['account.manage', 'cart.manage', 'checkout.create', 'orders.view_own', 'orders.cancel_own', 'returns.create', 'reviews.create'];
        foreach ($customerCodes as $code) {
            DB::table('permissions')->insertOrIgnore(['code' => $code, 'description' => null, 'created_at' => $now, 'updated_at' => $now]);
        }
        $customerPermissionIds = DB::table('permissions')->whereIn('code', $customerCodes)->pluck('id')->map(fn ($id) => [
            'role_id' => $customerId, 'permission_id' => $id, 'created_at' => $now, 'updated_at' => $now,
        ])->all();
        DB::table('role_permissions')->insert($customerPermissionIds);

        $roles = DB::table('roles')->pluck('id', 'name');
        foreach (DB::table('users')->get(['id', 'role']) as $user) {
            $roleId = $roles[$user->role] ?? $roles['customer'];
            DB::table('role_user')->insert([
                'user_id' => $user->id, 'role_id' => $roleId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
