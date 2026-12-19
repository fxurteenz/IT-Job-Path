<?php

namespace App\Actions\Employer;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class WithdrawJobPosting
{
    public function execute(User $user, int|string $id): JobPosting
    {
        return DB::transaction(function () use ($user, $id): JobPosting {
            $posting = JobPosting::query()
                ->where('company_id', $user->company_id)
                ->lockForUpdate()
                ->findOrFail($id);

            Gate::authorize('withdraw', $posting);

            if ($posting->status !== JobPostingStatus::Pending) {
                abort(409, 'ดึงกลับได้เฉพาะประกาศที่รอตรวจสอบ');
            }

            $posting->update([
                'status' => JobPostingStatus::Draft,
                'submitted_at' => null,
                'approved_at' => null,
                'reviewed_by' => null,
                'rejection_reason' => null,
                'closed_at' => null,
            ]);

            return app(FindEmployerJobPosting::class)->execute($user, $posting->id);
        });
    }
}
