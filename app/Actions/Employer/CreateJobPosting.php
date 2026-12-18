<?php

namespace App\Actions\Employer;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class CreateJobPosting
{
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

        return DB::transaction(function () use ($user, $data, $isSubmit, $expiresAt): JobPosting {
            $posting = JobPosting::query()->create([
                'company_id' => $user->company_id,
                'job_role_id' => (int) $data['job_role_id'],
                'created_by' => $user->id,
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
                'rejection_reason' => null,
                'closed_at' => null,
                'expires_at' => $expiresAt,
            ]);

            $posting->skills()->sync($this->formatSkillPivot($data['skills'] ?? []));

            return $posting->load([
                'jobRole' => fn ($role) => $role->withTrashed()->with('category'),
                'skills' => fn ($skills) => $skills->withTrashed()->with('category'),
            ]);
        });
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
