<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request and verify user role(s).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::error(
                    message: 'กรุณาเข้าสู่ระบบก่อนใช้งาน',
                    code: 'UNAUTHENTICATED',
                    status: 401,
                );
            }

            return redirect()->guest(route('login'));
        }

        if (! $user->is_active) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::error(
                    message: 'บัญชีผู้ใช้งานของคุณถูกระงับชั่วคราว',
                    code: 'FORBIDDEN',
                    status: 403,
                );
            }

            abort(403, 'บัญชีผู้ใช้งานของคุณถูกระงับชั่วคราว');
        }

        $userRole = $user->role instanceof UserRole ? $user->role->value : (string) $user->role;

        if (! in_array($userRole, $roles, true)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::error(
                    message: 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้',
                    code: 'FORBIDDEN',
                    status: 403,
                );
            }

            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้');
        }

        return $next($request);
    }
}
