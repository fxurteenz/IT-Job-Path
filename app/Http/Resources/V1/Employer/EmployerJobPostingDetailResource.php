<?php

namespace App\Http\Resources\V1\Employer;

use App\Enums\SkillLevel;
use App\Models\Skill;
use Illuminate\Http\Request;

final class EmployerJobPostingDetailResource extends EmployerJobPostingSummaryResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'skills' => $this->skills->map(fn (Skill $skill) => [
                'skill_id' => $skill->id,
                ...$this->termFields($skill, $skill->pivot->raw_skill_name),
                'required_level' => SkillLevel::from((int) $skill->pivot->required_level)->toArray(),
                'is_required' => (bool) $skill->pivot->is_required,
            ])->all(),
        ];
    }
}
