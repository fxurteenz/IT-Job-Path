<?php

namespace App\Actions\Admin\Skills;

use App\Enums\ApprovalStatus;
use App\Models\Skill;
use App\Models\User;
use App\Support\SlugGenerator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class AddSkillKeyword
{
    /**
     * @return array{skill: Skill, keyword_name: string}
     */
    public function execute(User $admin, int $skillId, string $rawName): array
    {
        $keywordName = trim($rawName);

        $canonical = DB::transaction(function () use ($admin, $skillId, $keywordName): Skill {
            $locked = Skill::query()->canonical()->lockForUpdate()->findOrFail($skillId);

            Skill::query()->create([
                'skill_category_id' => null,
                'canonical_id' => $locked->id,
                'name' => $keywordName,
                'slug' => SlugGenerator::generate(Skill::class, $keywordName, 'skill'),
                'description' => null,
                'status' => ApprovalStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $locked;
        });

        Cache::forget('public_overview');

        return [
            'skill' => SkillSupport::loadCanonical($canonical),
            'keyword_name' => $keywordName,
        ];
    }
}
