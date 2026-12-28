<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Admin\JobRoles\DeleteJobRoleCategory;
use App\Actions\Admin\JobRoles\ListJobRoleCategories;
use App\Actions\Admin\JobRoles\SaveJobRoleCategory;
use App\Http\Requests\V1\Admin\SaveJobRoleCategoryRequest;
use App\Http\Resources\V1\Admin\AdminJobRoleCategoryResource;
use App\Models\JobRoleCategory;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class JobRoleCategoryController
{
    public function index(ListJobRoleCategories $action): JsonResponse
    {
        return ApiResponse::collection(AdminJobRoleCategoryResource::collection($action->execute()));
    }

    public function store(SaveJobRoleCategoryRequest $request, SaveJobRoleCategory $action): JsonResponse
    {
        return ApiResponse::created(
            new AdminJobRoleCategoryResource($action->execute($request->validated())),
            'เพิ่มหมวดหมู่เรียบร้อยแล้ว',
        );
    }

    public function update(SaveJobRoleCategoryRequest $request, JobRoleCategory $jobRoleCategory, SaveJobRoleCategory $action): JsonResponse
    {
        return ApiResponse::success(
            new AdminJobRoleCategoryResource($action->execute($request->validated(), $jobRoleCategory)),
            'แก้ไขหมวดหมู่เรียบร้อยแล้ว',
        );
    }

    public function destroy(JobRoleCategory $jobRoleCategory, DeleteJobRoleCategory $action): JsonResponse
    {
        $action->execute($jobRoleCategory);

        return ApiResponse::success(null, 'ลบหมวดหมู่เรียบร้อยแล้ว');
    }
}
