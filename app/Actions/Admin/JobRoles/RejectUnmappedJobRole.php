<?php

namespace App\Actions\Admin\JobRoles;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\JobRole;
use Illuminate\Support\Facades\DB;

final class RejectUnmappedJobRole
{
    public function execute(JobRole $role, string $reason, int $adminId): array
    {
        $count = DB::transaction(function () use ($role, $reason, $adminId) {
            $term = JobRole::query()->unmapped()->lockForUpdate()->findOrFail($role->id);
            $review = ['reviewed_by' => $adminId, 'rejection_reason' => $reason];
            $term->update(['status' => ApprovalStatus::Rejected, 'reviewed_at' => now()] + $review);

            return $term->jobPostings()->where('status', '!=', JobPostingStatus::Draft)->update(['status' => JobPostingStatus::Rejected,
                'approved_at' => null] + $review);
        });
        JobRoleSupport::refreshStats($role->id);

        return ['id' => $role->id, 'unpublished_postings_count' => $count];
    }
}
