<?php

namespace App\Actions\Admin;

use App\Actions\Analytics\RecalculateJobRoleStats;
use Illuminate\Support\Facades\Cache;

final class RecalculateAdminStats
{
    /**
     * @return array{scope: string, job_role_id: int|null, recalculated_at: string}
     */
    public function execute(?int $jobRoleId = null): array
    {
        app(RecalculateJobRoleStats::class)->execute($jobRoleId);
        Cache::forget('public_overview');

        return [
            'scope' => $jobRoleId !== null ? 'single' : 'all',
            'job_role_id' => $jobRoleId,
            'recalculated_at' => now('Asia/Bangkok')->toIso8601String(),
        ];
    }
}
