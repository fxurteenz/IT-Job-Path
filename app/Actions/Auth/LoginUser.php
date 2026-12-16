<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class LoginUser
{
    public function execute(Request $request): User
    {
        $guard = Auth::guard('web');
        $credentials = $request->only('email', 'password') + ['is_active' => true];

        if (! $guard->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => ['อีเมลหรือรหัสผ่านไม่ถูกต้อง']]);
        }

        $request->session()->regenerate();

        return $guard->user()->loadMissing('company');
    }
}
