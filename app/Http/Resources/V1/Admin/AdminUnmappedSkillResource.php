<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Skill */
final class AdminUnmappedSkillResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'postings_count' => (int) ($this->postings_count ?? 0),
            'requested_by' => [
                'user_name' => $this->requester?->name,
                'company_name' => $this->requester?->company?->name,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
