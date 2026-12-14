<?php

use App\Http\Middleware\EnsureRole;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectGuestsTo('/login');
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof ValidationException) {
                return ApiResponse::error(
                    message: 'ข้อมูลที่กรอกไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง',
                    code: 'VALIDATION_ERROR',
                    status: $e->status,
                    errors: $e->errors(),
                );
            }

            if ($e instanceof AuthenticationException) {
                return ApiResponse::error(
                    message: 'กรุณาเข้าสู่ระบบก่อนใช้งาน',
                    code: 'UNAUTHENTICATED',
                    status: 401,
                );
            }

            if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
                return ApiResponse::error(
                    message: $e->getMessage() !== '' ? $e->getMessage() : 'คุณไม่มีสิทธิ์ดำเนินการนี้',
                    code: 'FORBIDDEN',
                    status: 403,
                );
            }

            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                return ApiResponse::error(
                    message: 'ไม่พบข้อมูลหรือทรัพยากรที่ร้องขอ',
                    code: 'NOT_FOUND',
                    status: 404,
                );
            }

            if ($e instanceof TokenMismatchException) {
                return ApiResponse::error(
                    message: 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง',
                    code: 'CSRF_MISMATCH',
                    status: 419,
                );
            }

            if ($e instanceof TooManyRequestsHttpException) {
                return ApiResponse::error(
                    message: 'มีการเรียกใช้งานถี่เกินกำหนด กรุณารอสักครู่แล้วลองใหม่',
                    code: 'TOO_MANY_REQUESTS',
                    status: 429,
                );
            }

            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
                $code = match ($status) {
                    400 => 'BAD_REQUEST',
                    401 => 'UNAUTHENTICATED',
                    403 => 'FORBIDDEN',
                    404 => 'NOT_FOUND',
                    409 => 'CONFLICT',
                    419 => 'CSRF_MISMATCH',
                    422 => 'VALIDATION_ERROR',
                    429 => 'TOO_MANY_REQUESTS',
                    default => $status >= 500 ? 'SERVER_ERROR' : 'HTTP_ERROR',
                };

                return ApiResponse::error(
                    message: $e->getMessage() !== '' ? $e->getMessage() : 'คำขอไม่ถูกต้อง',
                    code: $code,
                    status: $status,
                );
            }

            return ApiResponse::error(
                message: config('app.debug')
                    ? $e->getMessage()
                    : 'เกิดข้อผิดพลาดภายในระบบ กรุณาลองใหม่อีกครั้ง',
                code: 'SERVER_ERROR',
                status: 500,
            );
        });
    })->create();
