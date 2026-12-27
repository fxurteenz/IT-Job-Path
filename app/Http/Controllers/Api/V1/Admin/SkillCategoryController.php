<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Admin\Skills\DeleteSkillCategory;
use App\Actions\Admin\Skills\ListSkillCategories;
use App\Actions\Admin\Skills\SaveSkillCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\SaveCategoryRequest;
use App\Http\Resources\V1\Admin\AdminSkillCategoryResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class SkillCategoryController extends Controller
{
    public function index(ListSkillCategories $listSkillCategories): JsonResponse
    {
        return ApiResponse::collection(
            AdminSkillCategoryResource::collection($listSkillCategories->execute()),
        );
    }

    public function store(
        SaveCategoryRequest $request,
        SaveSkillCategory $saveSkillCategory,
    ): JsonResponse {
        $category = $saveSkillCategory->execute($request->validated());

        return ApiResponse::created(
            data: new AdminSkillCategoryResource($category),
            message: 'สร้างหมวดหมู่ทักษะเรียบร้อยแล้ว',
        );
    }

    public function update(
        int $skillCategory,
        SaveCategoryRequest $request,
        SaveSkillCategory $saveSkillCategory,
    ): JsonResponse {
        $category = $saveSkillCategory->execute($request->validated(), $skillCategory);

        return ApiResponse::success(
            data: new AdminSkillCategoryResource($category),
            message: 'แก้ไขหมวดหมู่ทักษะเรียบร้อยแล้ว',
        );
    }

    public function destroy(
        int $skillCategory,
        DeleteSkillCategory $deleteSkillCategory,
    ): JsonResponse {
        $deleteSkillCategory->execute($skillCategory);

        return ApiResponse::success(
            data: null,
            message: 'ลบหมวดหมู่ทักษะเรียบร้อยแล้ว',
        );
    }
}
