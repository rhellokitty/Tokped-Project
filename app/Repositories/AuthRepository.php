<?php

namespace App\Repositories;

use App\interfaces\AuthRepositoryInterface;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthRepository implements AuthRepositoryInterface
{
    public function register(array $data)
    {
        DB::beginTransaction();

        try {
            $user = new User();
            $user->name = $data['name'];
            $user->email = $data['email'];
            if (!empty($data['profile_picture'])) {
                $user->profile_picture = $data['profile_picture']->store('assets/user', 'public');
            }
            $user->password = bcrypt($data['password']);
            $user->save();

            $user->assignRole($data['role']);

            if ($data['role'] === 'buyer') {
                $user->buyers()->create([
                    'profile_picture' => $user->profile_picture,
                    'phone_number' => null,
                ]);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            DB::commit();

            $user->load(['roles.permissions', 'store', 'buyers']);
            $user->permissions = $this->extractPermissions($user);
            $user->token = $token;

            return $user;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage(), (int) $e->getCode());
        }
    }

    public function login(array $data)
    {
        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw new Exception('Email atau kata sandi salah', 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        $user->load(['roles.permissions', 'store', 'buyers']);
        $user->permissions = $this->extractPermissions($user);
        $user->token = $token;

        return $user;
    }

    public function me()
    {
        /** @var User|null $user */
        $user = Auth::guard('sanctum')->user();

        if (!$user) {
            throw new Exception('Unauthorized', 401);
        }

        $user->load(['roles.permissions', 'store', 'buyers']);
        $user->permissions = $this->extractPermissions($user);

        return $user;
    }

    public function logout()
    {
        /** @var User|null $user */
        $user = Auth::guard('sanctum')->user();

        if (!$user) {
            throw new Exception('Unauthorized', 401);
        }

        $token = $user->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return null;
    }

    private function extractPermissions(User $user): array
    {
        return $user->getAllPermissions()
            ->pluck('name')
            ->unique()
            ->values()
            ->toArray();
    }
}
