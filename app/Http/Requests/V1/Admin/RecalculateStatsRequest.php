<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\ApprovalStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RecalculateStatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'job_role_id' => [
                'nullable',
                'integer',
                Rule::exists('job_roles', 'id')
                    ->where('status', ApprovalStatus::Approved->value)
                    ->whereNull('canonical_id')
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
            'job_role_id.integer' => 'รหัสตำแหน่งงานต้องเป็นจำนวนเต็ม',
            'job_role_id.exists' => 'ไม่พบตำแหน่งงานกลางที่ระบุ',
        ];
    }
}
