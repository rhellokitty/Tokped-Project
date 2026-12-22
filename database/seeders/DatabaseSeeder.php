<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            StoreSeeder::class,
            BuyerSeeder::class,
            ProductCategorySeeder::class,
            ProductSeeder::class,
            TransactionSeeder::class
        ]);
    }
}
