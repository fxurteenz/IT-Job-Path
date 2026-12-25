<?php

namespace App\Actions\Employer;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class UpdateJobPosting
{
    public function __construct(private readonly ResolvePostingTerms $terms) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, JobPosting|int|string $posting, array $data): JobPosting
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
                $oldJobRoleId = $wasApproved && JobPosting::countedInStats()->whereKey($locked->id)->exists()
                    ? $locked->job_role_id : null;
                $terms = $this->terms->execute($user, $data, $locked);

                $preserveRejectionReason = ! $isSubmit
                    && in_array($locked->status, [JobPostingStatus::Draft, JobPostingStatus::Rejected], true);

                $locked->update([
                    'job_role_id' => $terms['job_role_id'],
                    'raw_job_role_name' => $terms['raw_job_role_name'],
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'employment_type' => $data['employment_type'],
                    'work_mode' => $data['work_mode'],
                    'location' => $data['location'] ?? null,
                    'salary_min' => isset($data['salary_min']) ? (int) $data['salary_min'] : null,
                    'salary_max' => isset($data['salary_max']) ? (int) $data['salary_max'] : null,
                    'positions' => (int) $data['positions'],
                    'status' => $isSubmit ? JobPostingStatus::Approved : JobPostingStatus::Draft,
                    'submitted_at' => $isSubmit ? now() : null,
                    'approved_at' => $isSubmit ? ($wasApproved ? $locked->approved_at : now()) : null,
                    'reviewed_by' => null,
                    'rejection_reason' => $preserveRejectionReason ? $locked->rejection_reason : null,
                    'closed_at' => null,
                    'expires_at' => $expiresAt,
                ]);

                $locked->skills()->sync($terms['pivot']);

                return app(FindEmployerJobPosting::class)->execute($user, $locked->id);
            },
            attempts: 3,
        );

        if ($wasApproved || $isSubmit) {
            Cache::forget('public_overview');
            $newJobRoleId = $updatedPosting->is_counted_in_stats ? $updatedPosting->job_role_id : null;
            foreach (array_unique(array_filter([$oldJobRoleId, $newJobRoleId])) as $roleId) {
                defer(fn () => app(RecalculateJobRoleStats::class)->execute($roleId));
            }
        }

        return $updatedPosting;
    }
}
