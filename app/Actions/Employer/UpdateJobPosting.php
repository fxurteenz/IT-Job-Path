<?php

namespace App\Actions\Employer;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class UpdateJobPosting
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{posting: JobPosting, was_approved: bool}
     */
    public function execute(User $user, JobPosting|int|string $posting, array $data): array
    {
        $postingId = $posting instanceof JobPosting ? $posting->id : $posting;
        $isSubmit = ($data['action'] ?? null) === 'submit';

        $expiresAt = isset($data['expires_at']) && $data['expires_at'] !== null
            ? Carbon::createFromFormat('Y-m-d', (string) $data['expires_at'], 'Asia/Bangkok')
                ->endOfDay()
                ->startOfSecond()
            : null;

        $wasApproved = false;
        $oldJobRoleId = null;

        $updatedPosting = DB::transaction(
            function () use ($user, $postingId, $data, $isSubmit, $expiresAt, &$wasApproved, &$oldJobRoleId): JobPosting {
                $locked = JobPosting::query()
                    ->where('company_id', $user->company_id)
                    ->lockForUpdate()
                    ->findOrFail($postingId);

                if ($locked->status === JobPostingStatus::Closed) {
                    abort(409, 'ประกาศงานที่ปิดรับสมัครแล้วไม่สามารถแก้ไขได้');
                }

                $wasApproved = $locked->status === JobPostingStatus::Approved;
                $oldJobRoleId = (int) $locked->job_role_id;

                $preserveRejectionReason = ! $isSubmit
                    && in_array($locked->status, [JobPostingStatus::Draft, JobPostingStatus::Rejected], true);

                $locked->update([
                    'job_role_id' => (int) $data['job_role_id'],
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'employment_type' => $data['employment_type'],
                    'work_mode' => $data['work_mode'],
                    'location' => $data['location'] ?? null,
                    'salary_min' => isset($data['salary_min']) ? (int) $data['salary_min'] : null,
                    'salary_max' => isset($data['salary_max']) ? (int) $data['salary_max'] : null,
                    'positions' => (int) $data['positions'],
                    'status' => $isSubmit ? JobPostingStatus::Pending : JobPostingStatus::Draft,
                    'submitted_at' => $isSubmit ? now() : null,
                    'approved_at' => null,
                    'reviewed_by' => null,
                    'rejection_reason' => $preserveRejectionReason ? $locked->rejection_reason : null,
                    'closed_at' => null,
                    'expires_at' => $expiresAt,
                ]);

                $locked->skills()->sync($this->formatSkillPivot($data['skills'] ?? []));

                return $locked->load([
                    'jobRole' => fn ($role) => $role->withTrashed()->with('category'),
                    'skills' => fn ($skills) => $skills->withTrashed()->with('category'),
                ]);
            },
        );

        if ($wasApproved && $oldJobRoleId !== null) {
            defer(fn () => app(RecalculateJobRoleStats::class)->execute($oldJobRoleId));
        }

        return [
            'posting' => $updatedPosting,
            'was_approved' => $wasApproved,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $skills
     * @return array<int, array{required_level: int, is_required: bool}>
     */
    private function formatSkillPivot(array $skills): array
    {
        $pivot = [];

        foreach ($skills as $item) {
            $pivot[(int) $item['skill_id']] = [
                'required_level' => (int) $item['required_level'],
                'is_required' => (bool) $item['is_required'],
            ];
        }

        return $pivot;
    }
}
