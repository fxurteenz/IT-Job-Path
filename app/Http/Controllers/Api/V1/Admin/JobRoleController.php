<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Admin\JobRoles\AddJobRoleKeyword;
use App\Actions\Admin\JobRoles\DeleteAdminJobRole;
use App\Actions\Admin\JobRoles\ListAdminJobRoles;
use App\Actions\Admin\JobRoles\MapAdminJobRole;
use App\Actions\Admin\JobRoles\RejectUnmappedJobRole;
use App\Actions\Admin\JobRoles\RemoveJobRoleKeyword;
use App\Actions\Admin\JobRoles\SaveAdminJobRole;
use App\Actions\Admin\JobRoles\SwapCanonicalJobRole;
use App\Http\Requests\V1\Admin\ListAdminTermsRequest;
use App\Http\Requests\V1\Admin\MapTermRequest;
use App\Http\Requests\V1\Admin\RejectReasonRequest;
use App\Http\Requests\V1\Admin\SaveJobRoleRequest;
use App\Http\Requests\V1\Admin\StoreKeywordRequest;
use App\Http\Requests\V1\Admin\SwapCanonicalRequest;
use App\Http\Resources\V1\Admin\AdminJobRoleResource;
use App\Http\Resources\V1\Admin\AdminTermRejectResource;
use App\Http\Resources\V1\Admin\AdminUnmappedJobRoleResource;
use App\Models\JobRole;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class JobRoleController
{
    public function index(ListAdminTermsRequest $request, ListAdminJobRoles $action): JsonResponse
    {
        [$page, $counts] = $action->execute($request->validated());

        return ApiResponse::paginated(
            $page, $request->input('group') === 'unmapped' ? AdminUnmappedJobRoleResource::class : AdminJobRoleResource::class,
            ['group_counts' => $counts],
        );
    }

    public function store(SaveJobRoleRequest $request, SaveAdminJobRole $action): JsonResponse
    {
        return ApiResponse::created(
            new AdminJobRoleResource($action->execute($request->validated(), $request->user()->id)),
            'เพิ่มตำแหน่งงานเรียบร้อยแล้ว',
        );
    }

    public function update(SaveJobRoleRequest $request, JobRole $jobRole, SaveAdminJobRole $action): JsonResponse
    {
        return ApiResponse::success(
            new AdminJobRoleResource($action->execute($request->validated(), $request->user()->id, $jobRole)),
            'แก้ไขตำแหน่งงานเรียบร้อยแล้ว',
        );
    }

    public function destroy(JobRole $jobRole, DeleteAdminJobRole $action): JsonResponse
    {
        $action->execute($jobRole);

        return ApiResponse::success(null, 'ลบตำแหน่งงานเรียบร้อยแล้ว');
    }

    public function map(MapTermRequest $request, MapAdminJobRole $action): JsonResponse
    {
        return ApiResponse::success(
            new AdminJobRoleResource($action->execute($request->sourceTerm(), $request->validated(), $request->user()->id)),
            'จัดกลุ่มตำแหน่งงานเรียบร้อยแล้ว',
        );
    }

    public function addKeyword(StoreKeywordRequest $request, int $jobRole, AddJobRoleKeyword $action): JsonResponse
    {
        return ApiResponse::created(
            new AdminJobRoleResource($action->execute($jobRole, $request->validated('name'), $request->user()->id)),
            'เพิ่มคำพ้องเรียบร้อยแล้ว',
        );
    }

    public function removeKeyword(JobRole $jobRole, JobRole $keyword, RemoveJobRoleKeyword $action): JsonResponse
    {
        return ApiResponse::success(
            new AdminJobRoleResource($action->execute($jobRole, $keyword)),
            'นำคำพ้องออกจากกลุ่มเรียบร้อยแล้ว',
        );
    }

    public function swap(SwapCanonicalRequest $request, int $jobRole, SwapCanonicalJobRole $action): JsonResponse
    {
        return ApiResponse::success(
            new AdminJobRoleResource($action->execute($jobRole, $request->integer('keyword_id'), $request->user()->id)),
            'สลับตำแหน่งงานหลักเรียบร้อยแล้ว',
        );
    }

    public function reject(RejectReasonRequest $request, JobRole $jobRole, RejectUnmappedJobRole $action): JsonResponse
    {
        $result = $action->execute($jobRole, $request->validated('rejection_reason'), $request->user()->id);

        return ApiResponse::success(
            new AdminTermRejectResource($result),
            'ปฏิเสธคำตำแหน่งงานและถอดถอนประกาศงานที่เกี่ยวข้อง '.$result['unpublished_postings_count'].' รายการเรียบร้อยแล้ว',
        );
    }
}
