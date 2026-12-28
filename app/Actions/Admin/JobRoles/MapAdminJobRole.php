<?php

namespace App\Actions\Admin\JobRoles;

use App\Enums\ApprovalStatus;
use App\Models\JobRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MapAdminJobRole
{
    public function __construct(private SaveAdminJobRole $save) {}

    public function execute(JobRole $role, array $data, int $adminId): JobRole
    {
        $target = DB::transaction(function () use ($role, $data, $adminId) {
            if ($data['mode'] === 'promote_canonical') {
                $source = JobRole::query()->unmapped()->lockForUpdate()->findOrFail($role->id);
                $this->save->save($source, $data, $adminId);

                return $source;
            }
            $source = JobRole::whereNull('canonical_id')->whereIn('status', [ApprovalStatus::Approved, ApprovalStatus::Pending])->lockForUpdate()->findOrFail($role->id);
            $target = JobRoleSupport::canonical($data['canonical_id']);
            if ($source->is($target)) {
                throw ValidationException::withMessages(['canonical_id' => 'ไม่สามารถผูกตำแหน่งงานกับตัวเองได้']);
            }
            JobRoleSupport::attachGroup($source, $target, $adminId);

            return $target;
        }, 3);
        JobRoleSupport::refreshStats($target->id);

        return JobRoleSupport::details($target);
    }
}
