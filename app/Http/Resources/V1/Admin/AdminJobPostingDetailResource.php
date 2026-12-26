<?php

namespace App\Http\Resources\V1\Admin;

use App\Enums\SkillLevel;
use App\Models\Skill;
use Illuminate\Http\Request;

final class AdminJobPostingDetailResource extends AdminJobPostingResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = $this->jobRole;
        $canonicalRole = $this->resolveCanonical($role);
        $contact = $this->company->users->first();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'company' => [
                'id' => $this->company->id,
                'name' => $this->company->name,
                'contact_email' => $contact?->email,
                'status' => $this->company->status->toArray(),
            ],
            'job_role' => [
                'id' => $role->id,
                'display_name' => $this->raw_job_role_name ?? $role->name,
                'canonical_id' => $canonicalRole?->id,
                'canonical_name' => $canonicalRole?->name,
                'category_name' => $canonicalRole?->category?->name,
                'is_mapped' => $canonicalRole !== null,
            ],
            'employment_type' => $this->employment_type->toArray(),
            'work_mode' => $this->work_mode->toArray(),
            'location' => $this->location,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'positions' => $this->positions,
            'skills' => $this->skills->map(function (Skill $skill): array {
                $canonicalSkill = $this->resolveCanonical($skill);

                return [
                    'skill_id' => $skill->id,
                    'display_name' => $skill->pivot->raw_skill_name ?? $skill->name,
                    'canonical_id' => $canonicalSkill?->id,
                    'canonical_name' => $canonicalSkill?->name,
                    'is_mapped' => $canonicalSkill !== null,
                    'required_level' => SkillLevel::from((int) $skill->pivot->required_level)->toArray(),
                    'is_required' => (bool) $skill->pivot->is_required,
                ];
            })->all(),
            'is_counted_in_stats' => (bool) $this->is_counted_in_stats,
            'status' => $this->status->toArray(),
            'is_expired' => $this->expires_at?->isPast() ?? false,
            'rejection_reason' => $this->rejection_reason,
            'reviewed_by_name' => $this->reviewer?->name,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
