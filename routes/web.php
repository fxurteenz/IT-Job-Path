<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (Blade Page Shells Only) — Frontend Team Ownership
|--------------------------------------------------------------------------
|
| ใช้เฉพาะ Route::view() คู่กับ Middleware (guest, auth, role:*) เท่านั้น
| การดึงและบันทึกข้อมูลทั้งหมดให้เรียกผ่าน /api/v1/* จากฝั่ง Alpine.js
|
*/

// Public Pages
Route::view('/', 'pages.public.home')->name('home');
Route::view('/job-roles', 'pages.public.job-roles')->name('public.job-roles');
Route::view('/jobs', 'pages.public.jobs')->name('public.jobs');

// Guest Auth Pages
Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'pages.auth.login')->name('login');
    Route::view('/register/employer', 'pages.auth.register-employer')->name('register.employer');
});

// Employer Portal Shell
Route::prefix('employer')
    ->middleware(['auth', 'role:employer'])
    ->name('employer.')
    ->group(function (): void {
        Route::view('/', 'pages.employer.dashboard')->name('dashboard');

        // ระบบจัดการประกาศงาน (docs/fe/employer-job-postings.md ข้อ 1.1)
        Route::view('/job-postings', 'pages.employer.job-postings.index')
            ->name('job-postings.index');
        Route::view('/job-postings/create', 'pages.employer.job-postings.create')
            ->name('job-postings.create');
        Route::view('/job-postings/{id}/edit', 'pages.employer.job-postings.edit')
            ->whereNumber('id')
            ->name('job-postings.edit');
    });

// Admin Portal Shell
Route::prefix('admin')
    ->middleware(['auth', 'role:admin'])
    ->name('admin.')
    ->group(function (): void {
        Route::view('/', 'pages.admin.dashboard')->name('dashboard');
        Route::view('/companies', 'pages.admin.companies')->name('companies');
        Route::view('/job-postings', 'pages.admin.job-postings')->name('job-postings');
        Route::view('/skills', 'pages.admin.skills')->name('skills');
        Route::view('/job-roles', 'pages.admin.job-roles')->name('job-roles');
    });
