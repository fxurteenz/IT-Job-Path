<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Admin\RecalculateAdminStats;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\RecalculateStatsRequest;
use App\Http\Resources\V1\Admin\StatsRecalculateResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class StatsController extends Controller
{
    public function __invoke(
        RecalculateStatsRequest $request,
        RecalculateAdminStats $recalculateAdminStats,
    ): JsonResponse {
        $jobRoleId = $request->validated('job_role_id');
        $result = $recalculateAdminStats->execute($jobRoleId !== null ? (int) $jobRoleId : null);

        $message = $jobRoleId !== null
            ? 'คำนวณสถิติความต้องการทักษะใหม่เรียบร้อยแล้ว'
            : 'คำนวณสถิติความต้องการทักษะใหม่ทั้งหมดเรียบร้อยแล้ว';

        return ApiResponse::success(
            data: new StatsRecalculateResource($result),
            message: $message,
        );
    }
}
