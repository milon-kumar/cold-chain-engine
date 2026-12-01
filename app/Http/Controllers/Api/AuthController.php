<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;
use App\Services\ApiResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
     public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return ApiResponse::error('Invalid credentials', 401);
        }

        return ApiResponse::success([
            'token'     => $user->createToken('api')->plainTextToken,
            'tenant_id' => $user->tenant_id,
            'role'      => $user->role,
        ], 'Login successful');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return ApiResponse::success(new UserResource($user));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();
        return ApiResponse::success(null, 'Logged out successfully');
    }

}
