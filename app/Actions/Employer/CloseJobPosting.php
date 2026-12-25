<?php

namespace App\Actions\Employer;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CloseJobPosting
{
    public function execute(User $user, int|string $id): JobPosting
    {
        $posting = DB::transaction(function () use ($user, $id): JobPosting {
            $posting = JobPosting::query()
                ->where('company_id', $user->company_id)
                ->lockForUpdate()
                ->findOrFail($id);

            Gate::authorize('close', $posting);

            if ($posting->status !== JobPostingStatus::Approved) {
                abort(409, 'ปิดรับสมัครได้เฉพาะประกาศที่อนุมัติแล้ว');
            }

            $posting->update([
                'status' => JobPostingStatus::Closed,
                'closed_at' => now(),
            ]);

            return app(FindEmployerJobPosting::class)->execute($user, $posting->id);
        });

        Cache::forget('public_overview');

        return $posting;
    }
}
