<?php

namespace App\Actions\Admin\JobRoles;

use App\Enums\ApprovalStatus;
use App\Models\JobRole;
use Illuminate\Support\Facades\DB;

final class RemoveJobRoleKeyword
{
    public function execute(JobRole $role, JobRole $keyword): JobRole
    {
        $main = DB::transaction(function () use ($role, $keyword) {
            $main = JobRoleSupport::canonical($role->id);
            $term = $main->keywords()->lockForUpdate()->findOrFail($keyword->id);
            if ($term->jobPostings()->withTrashed()->exists()) {
                $term->update(['canonical_id' => null,
                    'status' => ApprovalStatus::Pending,
                    'reviewed_by' => null,
                    'reviewed_at' => null]);
            } else {
                $term->forceDelete();
            }

            return $main;
        });
        JobRoleSupport::refreshStats($main->id);

        return JobRoleSupport::details($main);
    }
}
