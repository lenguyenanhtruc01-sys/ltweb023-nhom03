<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'ho_ten' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'mat_khau' => ['nullable', 'string', 'min:8'],
        ]);

        $name = trim((string) ($data['name'] ?? $data['ho_ten'] ?? ''));
        $password = $data['password'] ?? $data['mat_khau'] ?? null;
        if ($name === '' || ! is_string($password)) {
            return response()->json([
                'message' => 'Thiếu họ tên hoặc mật khẩu.',
            ], 422);
        }
        $user = User::create([
            'name' => $name,
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($password),
            'vai_tro' => 'khach_hang',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Đăng ký thành công.',
            'user' => $this->publicUser($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['sometimes', 'required', 'string'],
            'mat_khau' => ['sometimes', 'required', 'string'],
        ]);

        $password = $data['password'] ?? $data['mat_khau'] ?? null;
        if (! is_string($password) || ! Auth::attempt(['email' => strtolower(trim($data['email'])), 'password' => $password])) {
            return response()->json(['message' => 'Email hoặc mật khẩu không đúng.'], 422);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'user' => $this->publicUser($request->user()),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->publicUser($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Đăng xuất thành công.']);
    }

    private function publicUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'vai_tro' => $user->vai_tro,
        ];
    }
}
