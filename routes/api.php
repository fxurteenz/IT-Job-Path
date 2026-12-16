<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Middleware\RequireSpaSession;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (/api/v1/*) — Backend Team Ownership
|--------------------------------------------------------------------------
|
| ทุก Endpoint ต้องคืนค่าตามรูปแบบมาตรฐานใน docs/api/README.md
| ผ่าน App\Support\ApiResponse และ API Resources เสมอ
|
*/

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)->name('api.v1.health');

    // Public endpoints (นักศึกษาและบุคคลทั่วไป: ดู Job Roles, สถิติ Skill, ค้นหาประกาศงาน)
    Route::prefix('public')->name('api.v1.public.')->group(function (): void {
        // ตัวอย่าง: Route::get('/job-roles', [JobRoleController::class, 'index']);
    });

    // Authentication endpoints (สมัครผู้ประกอบการ / เข้าสู่ระบบ / ออกจากระบบ / ข้อมูลผู้ใช้ปัจจุบัน)
    Route::prefix('auth')->name('api.v1.auth.')->group(function (): void {
        Route::middleware(['guest', RequireSpaSession::class])->group(function (): void {
            Route::post('/register/employer', [AuthController::class, 'registerEmployer'])
                ->middleware('throttle:5,1,register')->name('register.employer');
            Route::post('/login', [AuthController::class, 'login'])
                ->middleware('throttle:10,1,login')->name('login');
        });

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout'])->middleware(RequireSpaSession::class)->name('logout');
            Route::get('/me', [AuthController::class, 'me'])->name('me');
        });
    });

    // Employer endpoints (ต้องเข้าสู่ระบบและมีบทบาทเป็น employer)
    Route::prefix('employer')
        ->middleware(['auth:sanctum', 'role:employer'])
        ->name('api.v1.employer.')
        ->group(function (): void {
            // ตัวอย่าง: Route::apiResource('job-postings', EmployerJobPostingController::class);
        });

    // Admin endpoints (ต้องเข้าสู่ระบบและมีบทบาทเป็น admin)
    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'role:admin'])
        ->name('api.v1.admin.')
        ->group(function (): void {
            // ตัวอย่าง: Route::post('/stats/recalculate', RecalculateStatsController::class);
        });
});
