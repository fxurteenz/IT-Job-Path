<?php

namespace App\Actions\Admin\JobRoles;

use App\Models\JobRoleCategory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class DeleteJobRoleCategory
{
    public function execute(JobRoleCategory $category): void
    {
        DB::transaction(function () use ($category) {
            $category = JobRoleCategory::lockForUpdate()->findOrFail($category->id);
            abort_if($category->jobRoles()->withTrashed()->exists(), 409, 'ไม่สามารถลบหมวดหมู่ที่ยังมีตำแหน่งงานผูกอยู่ได้ กรุณาย้ายหมวดหมู่ก่อน');
            $category->delete();
        });
        Cache::forget('public_overview');
    }
}
