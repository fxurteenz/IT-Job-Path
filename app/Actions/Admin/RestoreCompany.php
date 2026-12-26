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

final class RestoreCompany
{
    public function execute(User $admin, int|string $companyId): Company
    {
        $affectedRoleIds = [];

        $company = DB::transaction(function () use ($admin, $companyId, &$affectedRoleIds): Company {
            $locked = Company::query()->lockForUpdate()->findOrFail($companyId);

            if ($locked->status === ApprovalStatus::Approved) {
                abort(409, 'บริษัทอยู่ในสถานะใช้งานปกติอยู่แล้ว');
            }

            $locked->update([
                'status' => ApprovalStatus::Approved,
                'rejection_reason' => null,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            $affectedRoleIds = JobPosting::query()
                ->where('company_id', $locked->id)
                ->where('status', JobPostingStatus::Closed)
                ->whereNotNull('approved_at')
                ->distinct()
                ->pluck('job_role_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            return $locked->refresh();
        });

        Cache::forget('public_overview');

        if ($affectedRoleIds !== []) {
            defer(function () use ($affectedRoleIds): void {
                $recalculator = app(RecalculateJobRoleStats::class);

                foreach (array_unique($affectedRoleIds) as $roleId) {
                    $recalculator->execute($roleId);
                }
            });
        }

        return $company;
    }
}
