<?php

namespace App\Actions\Admin\Skills;

use App\Models\SkillCategory;
use App\Support\SlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class SaveSkillCategory
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?int $categoryId = null): SkillCategory
    {
        return DB::transaction(function () use ($data, $categoryId): SkillCategory {
            $name = trim((string) $data['name']);

            if ($categoryId === null) {
                $sortOrder = array_key_exists('sort_order', $data) && $data['sort_order'] !== null
                    ? (int) $data['sort_order']
                    : ((int) SkillCategory::query()->max('sort_order')) + 1;

                $category = SkillCategory::query()->create([
                    'name' => $name,
                    'slug' => SlugGenerator::generate(SkillCategory::class, $name, 'skill-category'),
                    'sort_order' => $sortOrder,
                ]);

                $category->canonical_skills_count = 0;

                return $category;
            }

            $category = SkillCategory::query()->lockForUpdate()->findOrFail($categoryId);

            $updates = ['name' => $name];
            if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null) {
                $updates['sort_order'] = (int) $data['sort_order'];
            }

            $category->update($updates);

            return $category->loadCount([
                'skills as canonical_skills_count' => fn (Builder $skills) => $skills->canonical(),
            ]);
        });
    }
}
