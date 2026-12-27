<?php

namespace App\Actions\Admin\Skills;

use App\Models\Skill;
use Illuminate\Support\Facades\DB;

final class DeleteAdminSkill
{
    public function execute(int $skillId): void
    {
        $affectedRoleIds = [];

        DB::transaction(function () use ($skillId, &$affectedRoleIds): void {
            $canonical = Skill::query()->canonical()->lockForUpdate()->findOrFail($skillId);

            $keywordIds = Skill::query()
                ->where('canonical_id', $canonical->id)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $affectedRoleIds = SkillSupport::affectedJobRoleIds([$canonical->id, ...$keywordIds]);

            Skill::query()->where('canonical_id', $canonical->id)->delete();
            $canonical->delete();
        });

        SkillSupport::dispatchStatsAndFlushCache($affectedRoleIds);
    }
}
