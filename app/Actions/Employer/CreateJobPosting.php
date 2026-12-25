<?php

namespace App\Actions\Employer;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CreateJobPosting
{
    public function __construct(private readonly ResolvePostingTerms $terms) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): JobPosting
    {
        $isSubmit = ($data['action'] ?? null) === 'submit';

        $expiresAt = isset($data['expires_at']) && $data['expires_at'] !== null
            ? Carbon::createFromFormat('Y-m-d', (string) $data['expires_at'], 'Asia/Bangkok')
                ->endOfDay()
                ->startOfSecond()
            : null;

        $posting = DB::transaction(function () use ($user, $data, $isSubmit, $expiresAt): JobPosting {
            $terms = $this->terms->execute($user, $data);
            $posting = JobPosting::query()->create([
                'company_id' => $user->company_id,
                'job_role_id' => $terms['job_role_id'],
                'raw_job_role_name' => $terms['raw_job_role_name'],
                'created_by' => $user->id,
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
                'approved_at' => $isSubmit ? now() : null,
                'reviewed_by' => null,
                'rejection_reason' => null,
                'closed_at' => null,
                'expires_at' => $expiresAt,
            ]);

            $posting->skills()->sync($terms['pivot']);

            return app(FindEmployerJobPosting::class)->execute($user, $posting->id);
        }, attempts: 3);

        if ($isSubmit) {
            Cache::forget('public_overview');
            if ($posting->is_counted_in_stats) {
                defer(fn () => app(RecalculateJobRoleStats::class)->execute($posting->job_role_id));
            }
        }

        return $posting;
    }
}
