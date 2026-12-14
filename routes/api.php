<?php

use App\Http\Controllers\Api\V1\HealthController;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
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
        Route::middleware('auth:sanctum')->get('/me', function (Request $request) {
            $user = $request->user()->loadMissing('company');

            return ApiResponse::success([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->toArray(),
                'company' => $user->company ? [
                    'id' => $user->company->id,
                    'name' => $user->company->name,
                    'status' => $user->company->status->toArray(),
                ] : null,
            ]);
        })->name('me');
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
