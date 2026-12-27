<?php

namespace App\Actions\Admin\Skills;

use App\Enums\ApprovalStatus;
use App\Models\Skill;
use Illuminate\Support\Facades\DB;

final class RemoveSkillKeyword
{
    /**
     * @return array{skill: Skill, message: string}
     */
    public function execute(int $skillId, int $keywordId): array
    {
        $affectedRoleIds = [];
        $message = '';

        $canonical = DB::transaction(
            function () use ($skillId, $keywordId, &$affectedRoleIds, &$message): Skill {
                $lockedCanonical = Skill::query()->canonical()->lockForUpdate()->findOrFail($skillId);

                $keyword = Skill::query()
                    ->where('canonical_id', $lockedCanonical->id)
                    ->lockForUpdate()
                    ->findOrFail($keywordId);

                $keywordName = $keyword->name;
                $hasLinkedPostings = DB::table('job_posting_skill')
                    ->where('skill_id', $keyword->id)
                    ->exists();

                if (! $hasLinkedPostings) {
                    $keyword->forceDelete();
                    $message = "ลบคำพ้อง '{$keywordName}' เรียบร้อยแล้ว";
                } else {
                    $affectedRoleIds = SkillSupport::affectedJobRoleIds([$keyword->id]);

                    $keyword->update([
                        'canonical_id' => null,
                        'status' => ApprovalStatus::Pending,
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                    ]);

                    $message = "ถอดคำพ้อง '{$keywordName}' กลับไปยังคิวรอจัดกลุ่มเรียบร้อยแล้ว";
                }

                return $lockedCanonical;
            },
        );

        SkillSupport::dispatchStatsAndFlushCache($affectedRoleIds);

        return [
            'skill' => SkillSupport::loadCanonical($canonical),
            'message' => $message,
        ];
    }
}
