<?php

use App\Http\Controllers\Api\V1\Admin\CompanyController;
use App\Http\Controllers\Api\V1\Admin\JobPostingController as AdminJobPostingController;
use App\Http\Controllers\Api\V1\Admin\JobRoleCategoryController;
use App\Http\Controllers\Api\V1\Admin\JobRoleController as AdminJobRoleController;
use App\Http\Controllers\Api\V1\Admin\OverviewController as AdminOverviewController;
use App\Http\Controllers\Api\V1\Admin\SkillCategoryController;
use App\Http\Controllers\Api\V1\Admin\SkillController as AdminSkillController;
use App\Http\Controllers\Api\V1\Admin\StatsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Employer\JobPostingController;
use App\Http\Controllers\Api\V1\Employer\JobPostingLifecycleController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\Public\JobRoleController;
use App\Http\Controllers\Api\V1\Public\OverviewController;
use App\Http\Controllers\Api\V1\Public\SkillController;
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

    // Public endpoints (นักศึกษาและบุคคลทั่วไป: ดูภาพรวมหน้าแรก, Job Roles, สถิติ Skill)
    Route::prefix('public')->name('api.v1.public.')->group(function (): void {
        Route::get('/overview', OverviewController::class)->name('overview');
        Route::get('/job-roles', [JobRoleController::class, 'index'])->name('job-roles.index');
        Route::get('/job-roles/{slug}/skills', [JobRoleController::class, 'skills'])->name('job-roles.skills');
        Route::get('/skills', [SkillController::class, 'index'])->name('skills.index');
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
            Route::controller(JobPostingController::class)->group(function (): void {
                Route::get('/job-postings', 'index')->name('job-postings.index');
                Route::get('/job-postings/{jobPosting}', 'show')
                    ->whereNumber('jobPosting')
                    ->name('job-postings.show');

                Route::middleware(RequireSpaSession::class)->group(function (): void {
                    Route::post('/job-postings', 'store')->name('job-postings.store');
                    Route::put('/job-postings/{jobPosting}', 'update')
                        ->whereNumber('jobPosting')
                        ->name('job-postings.update');
                });
            });

            Route::controller(JobPostingLifecycleController::class)
                ->middleware(RequireSpaSession::class)
                ->group(function (): void {
                    Route::post('/job-postings/{jobPosting}/submit', 'submit')
                        ->whereNumber('jobPosting')
                        ->name('job-postings.submit');
                    Route::post('/job-postings/{jobPosting}/close', 'close')
                        ->whereNumber('jobPosting')
                        ->name('job-postings.close');
                    Route::delete('/job-postings/{jobPosting}', 'destroy')
                        ->whereNumber('jobPosting')
                        ->name('job-postings.destroy');
                });
        });

    // Admin endpoints (ต้องเข้าสู่ระบบและมีบทบาทเป็น admin)
    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'role:admin'])
        ->name('api.v1.admin.')
        ->group(function (): void {
            // =========================================================================
            // [BE-1] Analytics & Post-Moderation (Stats, Companies, Job Postings)
            // =========================================================================
            Route::controller(CompanyController::class)->group(function (): void {
                Route::get('/companies', 'index')->name('companies.index');
                Route::get('/companies/{company}', 'show')
                    ->whereNumber('company')
                    ->name('companies.show');

                Route::middleware(RequireSpaSession::class)->group(function (): void {
                    Route::post('/companies/{company}/suspend', 'suspend')
                        ->whereNumber('company')
                        ->name('companies.suspend');
                    Route::post('/companies/{company}/restore', 'restore')
                        ->whereNumber('company')
                        ->name('companies.restore');
                });
            });

            Route::controller(AdminJobPostingController::class)->group(function (): void {
                Route::get('/job-postings', 'index')->name('job-postings.index');
                Route::get('/job-postings/{jobPosting}', 'show')
                    ->whereNumber('jobPosting')
                    ->name('job-postings.show');

                Route::middleware(RequireSpaSession::class)->group(function (): void {
                    Route::post('/job-postings/{jobPosting}/reject', 'reject')
                        ->whereNumber('jobPosting')
                        ->name('job-postings.reject');
                });
            });

            Route::middleware(RequireSpaSession::class)->group(function (): void {
                Route::post('/stats/recalculate', StatsController::class)->name('stats.recalculate');
            });

            // =========================================================================
            // [BE-2] Overview & Master Data (Overview, Categories, Skills, Job Roles)
            // =========================================================================
            Route::get('/overview', AdminOverviewController::class)->name('overview');

            Route::controller(SkillCategoryController::class)->group(function (): void {
                Route::get('/skill-categories', 'index')->name('skill-categories.index');

                Route::middleware(RequireSpaSession::class)->group(function (): void {
                    Route::post('/skill-categories', 'store')->name('skill-categories.store');
                    Route::put('/skill-categories/{skillCategory}', 'update')
                        ->whereNumber('skillCategory')
                        ->name('skill-categories.update');
                    Route::delete('/skill-categories/{skillCategory}', 'destroy')
                        ->whereNumber('skillCategory')
                        ->name('skill-categories.destroy');
                });
            });

            Route::controller(AdminSkillController::class)->group(function (): void {
                Route::get('/skills', 'index')->name('skills.index');
                Route::get('/skills/{skill}', 'show')
                    ->whereNumber('skill')
                    ->name('skills.show');

                Route::middleware(RequireSpaSession::class)->group(function (): void {
                    Route::post('/skills', 'store')->name('skills.store');
                    Route::put('/skills/{skill}', 'update')
                        ->whereNumber('skill')
                        ->name('skills.update');
                    Route::delete('/skills/{skill}', 'destroy')
                        ->whereNumber('skill')
                        ->name('skills.destroy');
                    Route::post('/skills/{skill}/map', 'map')
                        ->whereNumber('skill')
                        ->name('skills.map');
                    Route::post('/skills/{skill}/keywords', 'storeKeyword')
                        ->whereNumber('skill')
                        ->name('skills.keywords.store');
                    Route::delete('/skills/{skill}/keywords/{keyword}', 'destroyKeyword')
                        ->whereNumber(['skill', 'keyword'])
                        ->name('skills.keywords.destroy');
                    Route::post('/skills/{skill}/swap-canonical', 'swapCanonical')
                        ->whereNumber('skill')
                        ->name('skills.swap-canonical');
                    Route::post('/skills/{skill}/reject', 'reject')
                        ->whereNumber('skill')
                        ->name('skills.reject');
                });
            });

            Route::get('/job-role-categories', [JobRoleCategoryController::class, 'index'])->name('job-role-categories.index');
            Route::get('/job-roles', [AdminJobRoleController::class, 'index'])->name('job-roles.index');
            Route::middleware(RequireSpaSession::class)->group(function (): void {
                Route::post('/job-role-categories', [JobRoleCategoryController::class, 'store'])->name('job-role-categories.store');
                Route::put('/job-role-categories/{jobRoleCategory}', [JobRoleCategoryController::class, 'update'])->whereNumber('jobRoleCategory')->name('job-role-categories.update');
                Route::delete('/job-role-categories/{jobRoleCategory}', [JobRoleCategoryController::class, 'destroy'])->whereNumber('jobRoleCategory')->name('job-role-categories.destroy');
                Route::post('/job-roles', [AdminJobRoleController::class, 'store'])->name('job-roles.store');
                Route::put('/job-roles/{jobRole}', [AdminJobRoleController::class, 'update'])->whereNumber('jobRole')->name('job-roles.update');
                Route::delete('/job-roles/{jobRole}', [AdminJobRoleController::class, 'destroy'])->whereNumber('jobRole')->name('job-roles.destroy');
                Route::post('/job-roles/{jobRole}/map', [AdminJobRoleController::class, 'map'])->whereNumber('jobRole')->name('job-roles.map');
                Route::post('/job-roles/{jobRole}/keywords', [AdminJobRoleController::class, 'addKeyword'])->whereNumber('jobRole')->name('job-roles.keywords.store');
                Route::delete('/job-roles/{jobRole}/keywords/{keyword}', [AdminJobRoleController::class, 'removeKeyword'])->whereNumber('jobRole')->whereNumber('keyword')->name('job-roles.keywords.destroy');
                Route::post('/job-roles/{jobRole}/swap-canonical', [AdminJobRoleController::class, 'swap'])->whereNumber('jobRole')->name('job-roles.swap-canonical');
                Route::post('/job-roles/{jobRole}/reject', [AdminJobRoleController::class, 'reject'])->whereNumber('jobRole')->name('job-roles.reject');
            });
        });
});
