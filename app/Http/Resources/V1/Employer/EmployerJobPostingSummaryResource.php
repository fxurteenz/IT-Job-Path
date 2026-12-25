<?php

namespace App\Http\Resources\V1\Employer;

use App\Enums\ApprovalStatus;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin JobPosting */
class EmployerJobPostingSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $role = $this->jobRole;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'job_role' => [
                'id' => $role->id,
                ...$this->termFields($role, $this->raw_job_role_name),
            ],
            'employment_type' => $this->employment_type->toArray(),
            'work_mode' => $this->work_mode->toArray(),
            'location' => $this->location,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'positions' => $this->positions,
            'skills_count' => $this->skills_count ?? $this->skills->count(),
            'status' => $this->status->toArray(),
            'is_counted_in_stats' => (bool) $this->is_counted_in_stats,
            'is_expired' => $this->expires_at?->isPast() ?? false,
            'rejection_reason' => $this->rejection_reason,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    protected function termFields(JobRole|Skill $term, ?string $raw): array
    {
        $canonical = $term->canonical_id === null ? $term : $term->canonical;
        $mapped = ! $term->trashed() && $term->status === ApprovalStatus::Approved
            && $canonical?->status === ApprovalStatus::Approved;

        return [
            'name' => $raw ?? $term->name,
            'canonical_name' => $mapped ? $canonical->name : null,
            'slug' => $term->slug,
            'category_name' => $term->category?->name,
            'is_mapped' => $mapped,
            'is_available' => ! $term->trashed() && $term->status !== ApprovalStatus::Rejected,
        ];
    }
}
