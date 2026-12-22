<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
        });

        // Backfill existing stores with unique usernames so storefront store routes never resolve undefined.
        foreach (DB::table('stores')->whereNull('username')->cursor() as $store) {
            $base = Str::slug($store->name ?: 'store');

            do {
                $username = $base . '-s' . rand(100000, 999999);
            } while (DB::table('stores')->where('username', $username)->exists());

            DB::table('stores')->where('id', $store->id)->update(['username' => $username]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
