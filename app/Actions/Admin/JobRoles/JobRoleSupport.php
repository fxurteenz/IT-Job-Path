<?php

namespace App\Actions\Admin\JobRoles;

use App\Actions\Admin\RecalculateAdminStats;
use App\Enums\ApprovalStatus;
use App\Models\JobRole;
use Illuminate\Support\Facades\Cache;

final class JobRoleSupport
{
    public static function canonical(int $id): JobRole
    {
        return JobRole::query()->canonical()->lockForUpdate()->findOrFail($id);
    }

    public static function review(int $adminId): array
    {
        return [
            'status' => ApprovalStatus::Approved,
            'reviewed_by' => $adminId,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ];
    }

    public static function details(JobRole $role): JobRole
    {
        return $role->load(['category', 'keywords' => fn ($query) => $query->withCount('jobPostings')])->loadCount('jobPostings');
    }

    public static function refreshStats(int $id): void
    {
        Cache::forget('public_overview');
        defer(fn () => app(RecalculateAdminStats::class)->execute($id));
    }

    public static function attachGroup(JobRole $source, JobRole $target, int $adminId): void
    {
        $fields = ['canonical_id' => $target->id, 'job_role_category_id' => $target->job_role_category_id];
        $source->keywords()->update($fields);
        $source->update($fields + self::review($adminId));
    }
}
