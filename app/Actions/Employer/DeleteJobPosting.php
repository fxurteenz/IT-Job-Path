<?php

namespace App\Actions\Employer;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeleteJobPosting
{
    public function execute(User $user, int|string $id): void
    {
        $jobRoleId = DB::transaction(function () use ($user, $id): ?int {
            $posting = JobPosting::query()
                ->where('company_id', $user->company_id)
                ->lockForUpdate()
                ->findOrFail($id);

            Gate::authorize('delete', $posting);

            $counted = $posting->approved_at !== null
                && in_array($posting->status, [JobPostingStatus::Approved, JobPostingStatus::Closed], true);
            $posting->delete();

            return $counted ? $posting->job_role_id : null;
        });

        if ($jobRoleId !== null) {
            defer(fn () => app(RecalculateJobRoleStats::class)->execute($jobRoleId));
        }
    }
}
