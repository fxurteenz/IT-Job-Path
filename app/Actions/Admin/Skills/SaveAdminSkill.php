<?php

namespace App\Actions\Admin\Skills;

use App\Enums\ApprovalStatus;
use App\Models\Skill;
use App\Models\User;
use App\Support\SlugGenerator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SaveAdminSkill
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $admin, array $data, ?int $skillId = null): Skill
    {
        $canonical = DB::transaction(function () use ($admin, $data, $skillId): Skill {
            $name = trim((string) $data['name']);
            $categoryId = (int) $data['skill_category_id'];
            $description = isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null;

            if ($skillId === null) {
                $now = now();

                $skill = Skill::query()->create([
                    'skill_category_id' => $categoryId,
                    'canonical_id' => null,
                    'name' => $name,
                    'slug' => SlugGenerator::generate(Skill::class, $name, 'skill'),
                    'description' => $description,
                    'status' => ApprovalStatus::Approved,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => $now,
                ]);

                foreach ($data['keywords'] ?? [] as $rawKeyword) {
                    $keywordName = trim((string) $rawKeyword);
                    if ($keywordName === '') {
                        continue;
                    }

                    Skill::query()->create([
                        'skill_category_id' => null,
                        'canonical_id' => $skill->id,
                        'name' => $keywordName,
                        'slug' => SlugGenerator::generate(Skill::class, $keywordName, 'skill'),
                        'description' => null,
                        'status' => ApprovalStatus::Approved,
                        'reviewed_by' => $admin->id,
                        'reviewed_at' => $now,
                    ]);
                }

                return $skill;
            }

            $skill = Skill::query()->canonical()->lockForUpdate()->findOrFail($skillId);

            $skill->update([
                'name' => $name,
                'skill_category_id' => $categoryId,
                'description' => $description,
            ]);

            return $skill;
        });

        Cache::forget('public_overview');

        return SkillSupport::loadCanonical($canonical);
    }
}
