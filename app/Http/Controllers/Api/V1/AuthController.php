<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\GetCurrentUser;
use App\Actions\Auth\LoginUser;
use App\Actions\Auth\LogoutUser;
use App\Actions\Auth\RegisterEmployer;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Auth\LoginRequest;
use App\Http\Requests\V1\Auth\RegisterEmployerRequest;
use App\Http\Resources\V1\AuthUserResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuthController extends Controller
{
    public function registerEmployer(RegisterEmployerRequest $request, RegisterEmployer $action): JsonResponse
    {
        return ApiResponse::created(
            new AuthUserResource($action->execute($request->validated())),
            'ลงทะเบียนผู้ประกอบการเรียบร้อยแล้ว กรุณาเข้าสู่ระบบเพื่อติดตามสถานะการตรวจสอบข้อมูลบริษัท',
        );
    }

    public function login(LoginRequest $request, LoginUser $action): JsonResponse
    {
        return ApiResponse::success(new AuthUserResource($action->execute($request)), 'เข้าสู่ระบบเรียบร้อยแล้ว');
    }

    public function logout(Request $request, LogoutUser $action): JsonResponse
    {
        $action->execute($request);

        return ApiResponse::success(message: 'ออกจากระบบเรียบร้อยแล้ว');
    }

    public function me(Request $request, GetCurrentUser $action): JsonResponse
    {
        return ApiResponse::success(new AuthUserResource($action->execute($request->user())));
    }
}
