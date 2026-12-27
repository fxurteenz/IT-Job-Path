<?php

namespace App\Actions\Admin\Skills;

use App\Enums\ApprovalStatus;
use App\Models\Skill;
use App\Models\SkillLevelDescription;
use Illuminate\Support\Facades\DB;

final class SwapCanonicalSkill
{
    /**
     * @return array{skill: Skill, message: string}
     */
    public function execute(int $skillId, int $keywordId): array
    {
        $affectedRoleIds = [];

        $newCanonical = DB::transaction(function () use ($skillId, $keywordId, &$affectedRoleIds): Skill {
            $oldCanonical = Skill::query()->canonical()->lockForUpdate()->findOrFail($skillId);

            $promoted = Skill::query()
                ->where('canonical_id', $oldCanonical->id)
                ->where('status', ApprovalStatus::Approved)
                ->lockForUpdate()
                ->findOrFail($keywordId);

            $siblingIds = Skill::query()
                ->where('canonical_id', $oldCanonical->id)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $affectedRoleIds = SkillSupport::affectedJobRoleIds([$oldCanonical->id, ...$siblingIds]);

            $promoted->update([
                'canonical_id' => null,
                'skill_category_id' => $oldCanonical->skill_category_id,
                'description' => $oldCanonical->description,
            ]);

            // Transfer custom 1–5 skill level descriptions to the new canonical skill.
            SkillLevelDescription::query()->where('skill_id', $promoted->id)->delete();
            SkillLevelDescription::query()
                ->where('skill_id', $oldCanonical->id)
                ->update(['skill_id' => $promoted->id]);

            Skill::withTrashed()
                ->where('canonical_id', $oldCanonical->id)
                ->whereKeyNot($promoted->id)
                ->update(['canonical_id' => $promoted->id]);

            $oldCanonical->update([
                'canonical_id' => $promoted->id,
                'skill_category_id' => null,
                'description' => null,
            ]);

            return $promoted;
        });

        SkillSupport::dispatchStatsAndFlushCache($affectedRoleIds);

        return [
            'skill' => SkillSupport::loadCanonical($newCanonical),
            'message' => "สลับ '{$newCanonical->name}' ขึ้นเป็นชื่อรายการกลางหลักเรียบร้อยแล้ว",
        ];
    }
}
