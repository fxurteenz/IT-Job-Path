<?php

namespace App\Actions\Admin;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SuspendCompany
{
    /**
     * Suspend an active company, unpublish all its active postings, and exclude it from skill stats.
     *
     * @return array{company: Company, unpublished_postings_count: int}
     */
    public function execute(User $admin, int|string $companyId, string $reason): array
    {
        $affectedRoleIds = [];
        $unpublishedCount = 0;

        $company = DB::transaction(
            function () use ($admin, $companyId, $reason, &$affectedRoleIds, &$unpublishedCount): Company {
                $locked = Company::query()->lockForUpdate()->findOrFail($companyId);

                if ($locked->status === ApprovalStatus::Rejected) {
                    abort(409, 'บริษัทนี้ถูกระงับการใช้งานอยู่แล้ว');
                }

                $affectedRoleIds = JobPosting::query()
                    ->where('company_id', $locked->id)
                    ->whereIn('status', [JobPostingStatus::Approved, JobPostingStatus::Closed])
                    ->whereNotNull('approved_at')
                    ->distinct()
                    ->pluck('job_role_id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                $now = now();

                $unpublishedCount = JobPosting::query()
                    ->where('company_id', $locked->id)
                    ->where('status', JobPostingStatus::Approved)
                    ->update([
                        'status' => JobPostingStatus::Rejected->value,
                        'approved_at' => null,
                        'reviewed_by' => $admin->id,
                        'rejection_reason' => "บริษัทถูกระงับการใช้งาน: {$reason}",
                        'updated_at' => $now,
                    ]);

                $locked->update([
                    'status' => ApprovalStatus::Rejected,
                    'rejection_reason' => $reason,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => $now,
                ]);

                return $locked->refresh();
            },
        );

        Cache::forget('public_overview');

        if ($affectedRoleIds !== []) {
            defer(function () use ($affectedRoleIds): void {
                $recalculator = app(RecalculateJobRoleStats::class);

                foreach (array_unique($affectedRoleIds) as $roleId) {
                    $recalculator->execute($roleId);
                }
            });
        }

        return [
            'company' => $company,
            'unpublished_postings_count' => $unpublishedCount,
        ];
    }
}
