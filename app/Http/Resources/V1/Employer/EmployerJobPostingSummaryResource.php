<?php

namespace App\Http\Resources\V1\Employer;

use App\Enums\ApprovalStatus;
use App\Models\JobPosting;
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
                'name' => $role->name,
                'slug' => $role->slug,
                'category_name' => $role->category->name,
                'is_available' => ! $role->trashed() && $role->status === ApprovalStatus::Approved,
            ],
            'employment_type' => $this->employment_type->toArray(),
            'work_mode' => $this->work_mode->toArray(),
            'location' => $this->location,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'positions' => $this->positions,
            'skills_count' => $this->skills_count ?? $this->skills->count(),
            'status' => $this->status->toArray(),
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
}
