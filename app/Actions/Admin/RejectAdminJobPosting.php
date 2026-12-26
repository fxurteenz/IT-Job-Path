<?php

namespace App\Actions\Admin;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class RejectAdminJobPosting
{
    public function execute(User $admin, int|string $jobPostingId, string $reason): JobPosting
    {
        $wasPotentiallyCounted = false;
        $roleId = null;

        $posting = DB::transaction(
            function () use ($admin, $jobPostingId, $reason, &$wasPotentiallyCounted, &$roleId): JobPosting {
                $locked = JobPosting::query()
                    ->where('status', '!=', JobPostingStatus::Draft)
                    ->lockForUpdate()
                    ->findOrFail($jobPostingId);

                if ($locked->status === JobPostingStatus::Rejected) {
                    abort(409, 'ประกาศงานนี้ถูกถอดถอนอยู่แล้ว');
                }

                $wasPotentiallyCounted = $locked->approved_at !== null;
                $roleId = (int) $locked->job_role_id;

                $locked->update([
                    'status' => JobPostingStatus::Rejected,
                    'approved_at' => null,
                    'reviewed_by' => $admin->id,
                    'rejection_reason' => $reason,
                ]);

                $locked->is_counted_in_stats = false;

                return $locked;
            },
        );

        Cache::forget('public_overview');

        if ($wasPotentiallyCounted && $roleId !== null) {
            defer(fn () => app(RecalculateJobRoleStats::class)->execute($roleId));
        }

        return $posting;
    }
}
