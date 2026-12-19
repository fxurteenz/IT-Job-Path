<?php

namespace App\Http\Controllers\Api\V1\Employer;

use App\Actions\Employer\CloseJobPosting;
use App\Actions\Employer\DeleteJobPosting;
use App\Actions\Employer\SubmitJobPosting;
use App\Actions\Employer\WithdrawJobPosting;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Employer\EmployerJobPostingDetailResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class JobPostingLifecycleController extends Controller
{
    public function submit(Request $request, SubmitJobPosting $action, string $jobPosting): JsonResponse
    {
        $posting = $action->execute($request->user(), $jobPosting);

        return ApiResponse::success(new EmployerJobPostingDetailResource($posting), 'ส่งประกาศงานเพื่อรอการตรวจสอบเรียบร้อยแล้ว');
    }

    public function withdraw(Request $request, WithdrawJobPosting $action, string $jobPosting): JsonResponse
    {
        $posting = $action->execute($request->user(), $jobPosting);

        return ApiResponse::success(new EmployerJobPostingDetailResource($posting), 'ดึงประกาศงานกลับมาเป็นฉบับร่างเรียบร้อยแล้ว');
    }

    public function close(Request $request, CloseJobPosting $action, string $jobPosting): JsonResponse
    {
        $posting = $action->execute($request->user(), $jobPosting);

        return ApiResponse::success(new EmployerJobPostingDetailResource($posting), 'ปิดรับสมัครประกาศงานเรียบร้อยแล้ว');
    }

    public function destroy(Request $request, DeleteJobPosting $action, string $jobPosting): JsonResponse
    {
        $action->execute($request->user(), $jobPosting);

        return ApiResponse::success(null, 'ลบประกาศงานเรียบร้อยแล้ว');
    }
}
