<?php

namespace App\Actions\Admin\Skills;

use App\Enums\ApprovalStatus;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class MapAdminSkill
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{skill: Skill, message: string}
     */
    public function execute(User $admin, int $skillId, array $data): array
    {
        $affectedRoleIds = [];
        $message = '';

        $resultSkill = DB::transaction(
            function () use ($admin, $skillId, $data, &$affectedRoleIds, &$message): Skill {
                $source = Skill::query()
                    ->whereIn('status', [ApprovalStatus::Pending, ApprovalStatus::Approved])
                    ->lockForUpdate()
                    ->findOrFail($skillId);

                if ($data['mode'] === 'promote_canonical') {
                    if ($source->status !== ApprovalStatus::Pending) {
                        abort(409, 'ตั้งเป็นรายการกลางใหม่ได้เฉพาะคำใหม่ที่รอจัดกลุ่มเท่านั้น');
                    }

                    $newName = isset($data['name']) && trim((string) $data['name']) !== ''
                        ? trim((string) $data['name'])
                        : $source->name;

                    $description = isset($data['description']) && trim((string) $data['description']) !== ''
                        ? trim((string) $data['description'])
                        : null;

                    $source->update([
                        'name' => $newName,
                        'skill_category_id' => (int) $data['skill_category_id'],
                        'description' => $description,
                        'canonical_id' => null,
                        'status' => ApprovalStatus::Approved,
                        'reviewed_by' => $admin->id,
                        'reviewed_at' => now(),
                        'rejection_reason' => null,
                    ]);

                    $affectedRoleIds = SkillSupport::affectedJobRoleIds([$source->id]);
                    $message = "ตั้ง '{$source->name}' เป็นรายการกลางใหม่เรียบร้อยแล้ว";

                    return $source;
                }

                $target = Skill::query()
                    ->canonical()
                    ->lockForUpdate()
                    ->findOrFail((int) $data['canonical_id']);

                $childIds = Skill::query()
                    ->where('canonical_id', $source->id)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                // Maintain flat 1-level hierarchy if merging an existing canonical skill with children.
                Skill::withTrashed()
                    ->where('canonical_id', $source->id)
                    ->update(['canonical_id' => $target->id]);

                $source->update([
                    'canonical_id' => $target->id,
                    'skill_category_id' => null,
                    'description' => null,
                    'status' => ApprovalStatus::Approved,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'rejection_reason' => null,
                ]);

                $affectedRoleIds = SkillSupport::affectedJobRoleIds([$source->id, ...$childIds]);
                $message = "จัดกลุ่มคำพ้องเข้ากับ '{$target->name}' เรียบร้อยแล้ว";

                return $target;
            },
        );

        SkillSupport::dispatchStatsAndFlushCache($affectedRoleIds);

        return [
            'skill' => SkillSupport::loadCanonical($resultSkill),
            'message' => $message,
        ];
    }
}
