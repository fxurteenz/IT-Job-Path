<?php

namespace App\Http\Resources\V1\Admin;

use App\Enums\ApprovalStatus;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin JobPosting */
class AdminJobPostingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = $this->jobRole;
        $canonicalRole = $this->resolveCanonical($role);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'company' => [
                'id' => $this->company->id,
                'name' => $this->company->name,
                'status' => $this->company->status->toArray(),
            ],
            'job_role' => [
                'id' => $role->id,
                'display_name' => $this->raw_job_role_name ?? $role->name,
                'canonical_name' => $canonicalRole?->name,
                'is_mapped' => $canonicalRole !== null,
            ],
            'employment_type' => $this->employment_type->toArray(),
            'work_mode' => $this->work_mode->toArray(),
            'skills_count' => $this->skills->count(),
            'unmapped_skills_count' => $this->skills
                ->filter(fn (Skill $skill): bool => ! $skill->trashed() && $skill->status === ApprovalStatus::Pending)
                ->count(),
            'is_counted_in_stats' => (bool) $this->is_counted_in_stats,
            'status' => $this->status->toArray(),
            'is_expired' => $this->expires_at?->isPast() ?? false,
            'rejection_reason' => $this->rejection_reason,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }

    protected function resolveCanonical(JobRole|Skill $term): JobRole|Skill|null
    {
        if ($term->trashed() || $term->status !== ApprovalStatus::Approved) {
            return null;
        }

        if ($term->canonical_id === null) {
            return $term;
        }

        $parent = $term->canonical;

        if ($parent === null || $parent->trashed() || $parent->status !== ApprovalStatus::Approved) {
            return null;
        }

        return $parent;
    }
}
