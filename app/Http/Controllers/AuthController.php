<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        $key = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->fail('Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.');
        }
        // Role and status are part of the credentials, so a wrong role reads the same as a wrong password.
        if (! Auth::attempt($data + ['status' => 'active'], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            $this->fail('Email, password or role is not correct, or the account is inactive.');
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->route($data['role'].'.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
