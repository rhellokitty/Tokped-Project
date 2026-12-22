<?php

use App\Models\Buyer;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
});

test('register validates input and disallows registering as admin', function () {
    $this->postJson('/api/register', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'password', 'role']);

    $this->postJson('/api/register', [
        'name' => 'Test Admin',
        'email' => 'fakeadmin@example.com',
        'password' => 'password123',
        'role' => 'admin',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['role']);
});

test('register as buyer creates user, buyer profile, assigns role, and returns bearer token', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Rafli Buyer',
        'email' => 'rafli.buyer@example.com',
        'password' => 'password123',
        'role' => 'buyer',
    ]);

    $response->assertStatus(201)
        ->assertJson([
            'success' => true,
            'message' => 'Registrasi Berhasil',
            'data' => [
                'name' => 'Rafli Buyer',
                'email' => 'rafli.buyer@example.com',
                'role' => 'buyer',
            ],
        ])
        ->assertJsonStructure([
            'data' => ['id', 'name', 'email', 'role', 'permissions', 'token'],
        ]);

    $user = User::where('email', 'rafli.buyer@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->hasRole('buyer'))->toBeTrue();
    expect(Buyer::where('user_id', $user->id)->exists())->toBeTrue();
    expect(PersonalAccessToken::where('tokenable_id', $user->id)->count())->toBe(1);
});

test('register as store assigns store role without creating buyer profile', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Rafli Seller',
        'email' => 'rafli.store@example.com',
        'password' => 'password123',
        'role' => 'store',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.role', 'store');

    $user = User::where('email', 'rafli.store@example.com')->first();
    expect($user->hasRole('store'))->toBeTrue();
    expect(Buyer::where('user_id', $user->id)->exists())->toBeFalse();
});

test('login rejects wrong credentials and returns token on valid credentials', function () {
    $user = User::create([
        'name' => 'Login User',
        'email' => 'login@example.com',
        'password' => bcrypt('password123'),
    ]);
    $user->assignRole('buyer');

    $this->postJson('/api/login', [
        'email' => 'login@example.com',
        'password' => 'wrong-password',
    ])->assertStatus(401)
        ->assertJson([
            'success' => false,
            'data' => null,
        ]);

    $response = $this->postJson('/api/login', [
        'email' => 'login@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Login Berhasil',
            'data' => [
                'email' => 'login@example.com',
                'role' => 'buyer',
            ],
        ])
        ->assertJsonStructure([
            'data' => ['id', 'name', 'email', 'role', 'permissions', 'token'],
        ]);
});

test('me returns profile with permissions and logout revokes bearer token', function () {
    $this->getJson('/api/me')->assertStatus(401);

    $register = $this->postJson('/api/register', [
        'name' => 'Profile User',
        'email' => 'profile@example.com',
        'password' => 'password123',
        'role' => 'buyer',
    ]);

    $token = $register->json('data.token');

    $me = $this->withToken($token)->getJson('/api/me');
    $me->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Profile Berhasil Diambil',
            'data' => [
                'email' => 'profile@example.com',
                'role' => 'buyer',
            ],
        ]);
    expect($me->json('data.permissions'))->toContain('transaction-create');
    expect($me->json('data'))->not->toHaveKey('token');

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Logout Berhasil',
        ]);

    expect(PersonalAccessToken::count())->toBe(0);

    // Clear in-memory auth guard cache to simulate a fresh HTTP request
    $this->app['auth']->forgetGuards();

    $this->withToken($token)->getJson('/api/me')->assertStatus(401);
});
