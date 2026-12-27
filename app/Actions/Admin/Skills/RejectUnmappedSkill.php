<?php

namespace App\Actions\Admin\Skills;

use App\Enums\ApprovalStatus;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class RejectUnmappedSkill
{
    /**
     * @return array{id: int, detached_postings_count: int}
     */
    public function execute(User $admin, int $skillId): array
    {
        $affectedRoleIds = [];
        $detachedCount = 0;

        $id = DB::transaction(function () use ($admin, $skillId, &$affectedRoleIds, &$detachedCount): int {
            $skill = Skill::query()->lockForUpdate()->findOrFail($skillId);

            if ($skill->status !== ApprovalStatus::Pending) {
                abort(409, 'ปฏิเสธได้เฉพาะคำทักษะใหม่ที่อยู่ในสถานะรอจัดกลุ่มเท่านั้น');
            }

            $affectedRoleIds = SkillSupport::affectedJobRoleIds([$skill->id]);

            $detachedCount = JobPosting::query()
                ->whereExists(function (QueryBuilder $sub) use ($skill): void {
                    $sub->selectRaw('1')
                        ->from('job_posting_skill')
                        ->whereColumn('job_posting_skill.job_posting_id', 'job_postings.id')
                        ->where('job_posting_skill.skill_id', $skill->id);
                })
                ->count();

            DB::table('job_posting_skill')->where('skill_id', $skill->id)->delete();

            $skill->update([
                'status' => ApprovalStatus::Rejected,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $skill->id;
        });

        SkillSupport::dispatchStatsAndFlushCache($affectedRoleIds);

        return [
            'id' => $id,
            'detached_postings_count' => $detachedCount,
        ];
    }
}
