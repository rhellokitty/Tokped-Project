<?php

use App\Models\ProductCategory;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
});

it('filters paginated product categories by is_parent and includes childern_count', function () {
    $parent = ProductCategory::create([
        'name' => 'Elektronik Induk',
        'slug' => 'elektronik-induk',
        'tagline' => 'Tagline elektronik',
        'description' => 'Deskripsi elektronik',
    ]);

    ProductCategory::create([
        'parent_id' => $parent->id,
        'name' => 'Audio Sub',
        'slug' => 'audio-sub',
    ]);

    $response = $this->getJson('/api/product-category/all/paginated?is_parent=1&row_per_page=10')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($response->json('data.data'))->toHaveCount(1)
        ->and($response->json('data.data.0.id'))->toBe($parent->id)
        ->and($response->json('data.data.0.childern_count'))->toBe(1);
});

it('allows admin to create, inspect, update, and delete categories and sub-categories without image or description', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    Sanctum::actingAs($admin);

    $createParent = $this->postJson('/api/product-category', [
        'name' => 'Olahraga Test',
        'tagline' => 'Tetap Bugar',
        'description' => 'Peralatan olahraga',
    ])->assertCreated()
        ->assertJsonPath('success', true);

    $parentId = $createParent->json('data.id');
    expect($createParent->json('data.image'))->toBeNull();

    $createSub = $this->postJson('/api/product-category', [
        'parent_id' => $parentId,
        'name' => 'Sepeda Sub',
    ])->assertCreated()
        ->assertJsonPath('success', true);

    $subId = $createSub->json('data.id');

    $this->getJson("/api/product-category/{$parentId}")
        ->assertOk()
        ->assertJsonPath('data.childern_count', 1)
        ->assertJsonPath('data.childerns.0.id', $subId)
        ->assertJsonPath('data.childerns.0.image', null);

    $this->postJson("/api/product-category/{$subId}", [
        '_method' => 'PUT',
        'parent_id' => $parentId,
        'name' => 'Sepeda Gunung Sub',
    ])->assertOk()
        ->assertJsonPath('data.name', 'Sepeda Gunung Sub');

    $this->deleteJson("/api/product-category/{$subId}")
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->deleteJson("/api/product-category/{$parentId}")
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->getJson("/api/product-category/{$parentId}")
        ->assertNotFound()
        ->assertJsonPath('success', false);
});
