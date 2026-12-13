<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'phone'    => ['required', 'regex:/^01[0125][0-9]{8}$/', 'unique:users,phone'],
            'email'    => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'role'     => ['required', Rule::in([User::ROLE_PLAYER, User::ROLE_OWNER])], // الأدمن ما يتسجّلش من هنا
        ]);

        $user = User::create($data);

        return $this->success([
            'user'  => $this->userData($user),
            'token' => $user->createToken('mobile')->plainTextToken,
        ], 'Registered successfully.', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('phone', $data['phone'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->error('Invalid phone or password.', 401);
        }

        if (! $user->is_active) {
            return $this->error('Your account is disabled.', 403);
        }

        return $this->success([
            'user'  => $this->userData($user),
            'token' => $user->createToken('mobile')->plainTextToken,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success($this->userData($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Logged out.');
    }

    private function userData(User $user): array
    {
        return $user->only(['id', 'name', 'phone', 'email', 'role']);
    }
}
