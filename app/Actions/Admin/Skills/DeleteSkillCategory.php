<?php

namespace App\Actions\Admin\Skills;

use App\Models\SkillCategory;
use Illuminate\Support\Facades\DB;

final class DeleteSkillCategory
{
    public function execute(int $categoryId): void
    {
        DB::transaction(function () use ($categoryId): void {
            $category = SkillCategory::query()->lockForUpdate()->findOrFail($categoryId);

            if ($category->skills()->withTrashed()->exists()) {
                abort(409, 'ไม่สามารถลบหมวดหมู่ที่ยังมีทักษะผูกอยู่ได้ กรุณาย้ายหมวดหมู่ของทักษะก่อน');
            }

            $category->delete();
        });
    }
}
