<?php

namespace App\Http\Requests\V1\Public;

use Illuminate\Foundation\Http\FormRequest;

final class JobRoleSkillsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', 'string', 'in:6m,1y,all'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period.string' => 'ช่วงเวลาต้องเป็นข้อความ',
            'period.in' => 'ช่วงเวลาต้องเป็น 6m, 1y หรือ all เท่านั้น',
        ];
    }
}
