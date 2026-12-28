<?php

namespace App\Actions\Admin\JobRoles;

use App\Models\JobRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SwapCanonicalJobRole
{
    public function execute(JobRole $role, int $keywordId, int $adminId): JobRole
    {
        $target = DB::transaction(function () use ($role, $keywordId, $adminId) {
            $main = JobRoleSupport::canonical($role->id);
            $target = $main->keywords()->mappedKeyword()->lockForUpdate()->find($keywordId);
            if (! $target) {
                throw ValidationException::withMessages(['keyword_id' => 'กรุณาเลือกคำพ้องในกลุ่มนี้']);
            }
            $target->update(['canonical_id' => null,
                'job_role_category_id' => $main->job_role_category_id,
                'description' => $main->description] + JobRoleSupport::review($adminId));
            JobRoleSupport::attachGroup($main, $target, $adminId);

            return $target;
        });
        JobRoleSupport::refreshStats($target->id);

        return JobRoleSupport::details($target);
    }
}
