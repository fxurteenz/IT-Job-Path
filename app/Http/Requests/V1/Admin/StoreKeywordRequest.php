<?php

namespace App\Http\Requests\V1\Admin;

use App\Models\JobRole;
use App\Models\Skill;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class StoreKeywordRequest extends FormRequest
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
        $modelClass = $this->isSkillDomain() ? Skill::class : JobRole::class;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($modelClass): void {
                    $trimmed = trim((string) $value);
                    $normalized = mb_strtolower($trimmed);
                    if ($normalized === '') {
                        return;
                    }

                    if ($modelClass::withTrashed()->whereRaw('LOWER(name) = ?', [$normalized])->exists()) {
                        $fail("คำว่า '{$trimmed}' มีอยู่ในระบบแล้ว");
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'กรุณากรอกคำพ้องที่ต้องการเพิ่ม',
            'name.string' => 'คำพ้องต้องเป็นข้อความ',
            'name.max' => 'คำพ้องต้องมีความยาวไม่เกิน 255 ตัวอักษร',
        ];
    }

    private function isSkillDomain(): bool
    {
        return $this->routeIs('api.v1.admin.skills.*');
    }
}
