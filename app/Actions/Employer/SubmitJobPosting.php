<?php

namespace App\Actions\Employer;

use App\Enums\ApprovalStatus;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class SubmitJobPosting
{
    public function execute(User $user, int|string $id): JobPosting
    {
        return DB::transaction(function () use ($user, $id): JobPosting {
            $posting = JobPosting::query()
                ->where('company_id', $user->company_id)
                ->lockForUpdate()
                ->findOrFail($id);

            Gate::authorize('submit', $posting);

            if (! in_array($posting->status, [JobPostingStatus::Draft, JobPostingStatus::Rejected], true)) {
                abort(409, 'ส่งตรวจสอบได้เฉพาะฉบับร่างหรือประกาศที่ถูกปฏิเสธ');
            }

            $this->validatePosting($posting);

            $posting->update([
                'status' => JobPostingStatus::Pending,
                'submitted_at' => now(),
                'approved_at' => null,
                'reviewed_by' => null,
                'rejection_reason' => null,
                'closed_at' => null,
            ]);

            return app(FindEmployerJobPosting::class)->execute($user, $posting->id);
        });
    }

    private function validatePosting(JobPosting $posting): void
    {
        $errors = [];
        if (! $posting->jobRole()->where('status', ApprovalStatus::Approved)->exists()) {
            $errors['job_role_id'][] = 'ตำแหน่งงานไม่พร้อมใช้งาน';
        }

        $skills = $posting->skills()->withTrashed()->get();
        if ($skills->count() < 1 || $skills->count() > 15) {
            $errors['skills'][] = 'กรุณาระบุทักษะ 1 ถึง 15 รายการ';
        } elseif (! $skills->contains(fn ($skill) => (bool) $skill->pivot->is_required)) {
            $errors['skills'][] = 'กรุณาระบุทักษะจำเป็นอย่างน้อย 1 รายการ';
        }

        if ($skills->contains(fn ($skill) => $skill->trashed() || $skill->status !== ApprovalStatus::Approved)) {
            $errors['skills'][] = 'มีทักษะที่ไม่พร้อมใช้งาน';
        }

        if ($posting->expires_at?->isPast()) {
            $errors['expires_at'][] = 'วันหมดเขตรับสมัครผ่านไปแล้ว';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
