<?php

namespace Database\Seeders;

use App\Models\Buyers;
use Illuminate\Database\Seeder;

class BuyerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Buyers::factory()->count(10)->create();
    }
}
