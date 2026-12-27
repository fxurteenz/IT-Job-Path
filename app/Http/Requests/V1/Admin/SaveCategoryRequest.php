<?php

namespace App\Http\Requests\V1\Admin;

use App\Models\JobRoleCategory;
use App\Models\SkillCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

final class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->isAdmin() !== true) {
            return false;
        }

        // Ensure 404 takes precedence over 422 on PUT when target category does not exist.
        $ignoreId = $this->targetCategoryId();
        if ($ignoreId !== null) {
            $modelClass = $this->isSkillDomain() ? SkillCategory::class : JobRoleCategory::class;
            $modelClass::query()->findOrFail($ignoreId);
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $table = $this->isSkillDomain() ? 'skill_categories' : 'job_role_categories';
        $ignoreId = $this->targetCategoryId();

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($table, $ignoreId): void {
                    $normalized = mb_strtolower(trim((string) $value));
                    if ($normalized === '') {
                        return;
                    }

                    $query = DB::table($table)->whereRaw('LOWER(name) = ?', [$normalized]);
                    if ($ignoreId !== null) {
                        $query->where('id', '!=', $ignoreId);
                    }

                    if ($query->exists()) {
                        $fail('ชื่อหมวดหมู่นี้มีอยู่ในระบบแล้ว');
                    }
                },
            ],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'กรุณากรอกชื่อหมวดหมู่',
            'name.string' => 'ชื่อหมวดหมู่ต้องเป็นข้อความ',
            'name.max' => 'ชื่อหมวดหมู่ต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'sort_order.integer' => 'ลำดับการแสดงผลต้องเป็นจำนวนเต็มระหว่าง 0 ถึง 9999',
            'sort_order.min' => 'ลำดับการแสดงผลต้องเป็นจำนวนเต็มระหว่าง 0 ถึง 9999',
            'sort_order.max' => 'ลำดับการแสดงผลต้องเป็นจำนวนเต็มระหว่าง 0 ถึง 9999',
        ];
    }

    private function isSkillDomain(): bool
    {
        return $this->routeIs('api.v1.admin.skill-categories.*');
    }

    private function targetCategoryId(): ?int
    {
        $raw = $this->route('skillCategory') ?? $this->route('jobRoleCategory');

        return $raw !== null ? (int) $raw : null;
    }
}
