<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return $this->present($request->user());
    }

    public function register(Request $request): JsonResponse
    {
        $request->merge(['email' => $this->normalizeEmail($request)]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users'],
            'password' => ['required', 'string', 'max:72', Password::min(8)],
        ], [
            'email.unique' => 'Email này đã có tài khoản. Bạn đăng nhập nhé.',
            'email.email' => 'Email chưa đúng định dạng.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
        ]);

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        return $this->present($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->merge(['email' => $this->normalizeEmail($request)]);
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            // Same message for both cases, so it does not reveal which emails have accounts.
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu chưa đúng.']);
        }
        $request->session()->regenerate();

        return $this->present($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        // Not invalidate(): the same browser may also be signed in to the admin panel.
        $request->session()->regenerate(destroy: true);
        $request->session()->regenerateToken();

        return $this->present(null);
    }

    private function normalizeEmail(Request $request): mixed
    {
        $email = $request->input('email');

        return is_string($email) ? mb_strtolower(trim($email)) : $email;
    }

    private function present(?User $user, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $user?->only('name', 'email')], $status);
    }
}
