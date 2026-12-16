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
    });

// Admin Portal Shell
Route::prefix('admin')
    ->middleware(['auth', 'role:admin'])
    ->name('admin.')
    ->group(function (): void {
        Route::view('/', 'pages.admin.dashboard')->name('dashboard');
    });

// TODO(ลบออกก่อนเปิด PR): ดูหน้าแดชบอร์ดด้วย Mock data ระหว่างรอ API Login (เปิดเฉพาะ APP_ENV=local)
if (app()->isLocal()) {
    Route::view('/_preview/employer', 'pages.employer.dashboard')->name('employer.dashboard.preview');
}
