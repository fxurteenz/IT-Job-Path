<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\ApprovalStatus;
use App\Models\JobRole;
use App\Models\Skill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SwapCanonicalRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->isAdmin() !== true) {
            return false;
        }

        // Ensure canonical parent exists (404 before 422).
        $modelClass = $this->isSkillDomain() ? Skill::class : JobRole::class;
        $parentId = (int) ($this->route('skill') ?? $this->route('jobRole'));
        $modelClass::query()->canonical()->findOrFail($parentId);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $table = $this->isSkillDomain() ? 'skills' : 'job_roles';
        $parentId = (int) ($this->route('skill') ?? $this->route('jobRole'));

        return [
            'keyword_id' => [
                'required',
                'integer',
                Rule::exists($table, 'id')
                    ->where('canonical_id', $parentId)
                    ->where('status', ApprovalStatus::Approved->value)
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keyword_id.required' => 'กรุณาเลือกคำพ้องที่อยู่ในกลุ่มนี้',
            'keyword_id.integer' => 'กรุณาเลือกคำพ้องที่อยู่ในกลุ่มนี้',
            'keyword_id.exists' => 'กรุณาเลือกคำพ้องที่อยู่ในกลุ่มนี้',
        ];
    }

    private function isSkillDomain(): bool
    {
        return $this->routeIs('api.v1.admin.skills.*');
    }
}
