<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\LoginStoreRequest;
use App\Http\Requests\RegisterStoreRequest;
use App\Http\Resources\UserResource;
use App\interfaces\AuthRepositoryInterface;
use Exception;

class AuthController extends Controller
{
    private AuthRepositoryInterface $authRepository;

    public function __construct(AuthRepositoryInterface $authRepository)
    {
        $this->authRepository = $authRepository;
    }

    public function register(RegisterStoreRequest $request)
    {
        $validated = $request->validated();

        try {
            $user = $this->authRepository->register($validated);

            return ResponseHelper::jsonResponse(true, 'Registrasi Berhasil', new UserResource($user), 201);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function login(LoginStoreRequest $request)
    {
        $validated = $request->validated();

        try {
            $user = $this->authRepository->login($validated);

            return ResponseHelper::jsonResponse(true, 'Login Berhasil', new UserResource($user), 200);
        } catch (Exception $e) {
            $status = $e->getCode() === 401 ? 401 : 500;

            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, $status);
        }
    }

    public function me()
    {
        try {
            $user = $this->authRepository->me();

            return ResponseHelper::jsonResponse(true, 'Profile Berhasil Diambil', new UserResource($user), 200);
        } catch (Exception $e) {
            $status = $e->getCode() === 401 ? 401 : 500;

            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, $status);
        }
    }

    public function logout()
    {
        try {
            $this->authRepository->logout();

            return ResponseHelper::jsonResponse(true, 'Logout Berhasil', null, 200);
        } catch (Exception $e) {
            $status = $e->getCode() === 401 ? 401 : 500;

            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, $status);
        }
    }
}
