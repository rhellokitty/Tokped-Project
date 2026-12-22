<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    private array $permissions = [
        'dashboard-menu',

        'user-menu',
        'user-list',
        'user-create',
        'user-edit',
        'user-delete',

        'role-menu',
        'role-list',
        'role-create',
        'role-edit',
        'role-delete',

        'permission-menu',
        'permission-list',
        'permission-create',
        'permission-edit',
        'permission-delete',

        'store-menu',
        'store-list',
        'store-create',
        'store-edit',
        'store-verify',
        'store-delete',

        'store-balance-menu',
        'store-balance-list',

        'store-balance-history-menu',
        'store-balance-history-list',

        'withdrawal-menu',
        'withdrawal-list',
        'withdrawal-create',
        'withdrawal-edit',
        'withdrawal-approve',
        'withdrawal-delete',

        'buyer-menu',
        'buyer-list',
        'buyer-create',
        'buyer-edit',
        'buyer-delete',

        'product-category-menu',
        'product-category-list',
        'product-category-create',
        'product-category-edit',
        'product-category-delete',

        'product-menu',
        'product-list',
        'product-create',
        'product-edit',
        'product-delete',

        'transaction-menu',
        'transaction-list',
        'transaction-create',
        'transaction-edit',
        'transaction-delete',

        'product-review-menu',
        'product-review-list',
        'product-review-create',
        'product-review-edit',
        'product-review-delete',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'sanctum',
            ]);
        }
    }
}
