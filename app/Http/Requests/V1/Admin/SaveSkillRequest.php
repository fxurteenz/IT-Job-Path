<?php

namespace App\Http\Requests\V1\Admin;

use App\Models\Skill;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveSkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user()?->isAdmin() !== true) {
            return false;
        }

        // On PUT, ensure target skill is an active canonical skill (404 before 422).
        $skillId = $this->route('skill');
        if ($skillId !== null) {
            Skill::query()->canonical()->findOrFail((int) $skillId);
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $ignoreId = $this->route('skill') !== null ? (int) $this->route('skill') : null;

        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($ignoreId): void {
                    $normalized = mb_strtolower(trim((string) $value));
                    if ($normalized === '') {
                        return;
                    }

                    $query = Skill::withTrashed()->whereRaw('LOWER(name) = ?', [$normalized]);
                    if ($ignoreId !== null) {
                        $query->whereKeyNot($ignoreId);
                    }

                    if ($query->exists()) {
                        $fail('ชื่อทักษะนี้มีอยู่ในระบบแล้ว');
                    }
                },
            ],
            'skill_category_id' => ['required', 'integer', 'exists:skill_categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->isMethod('POST')) {
            $rules['keywords'] = ['nullable', 'array', 'max:20'];
            $rules['keywords.*'] = ['required', 'string', 'max:255'];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->isMethod('POST') || ! is_array($this->input('keywords'))) {
                    return;
                }

                $primaryName = mb_strtolower(trim((string) $this->input('name', '')));
                $seen = $primaryName !== '' ? [$primaryName => true] : [];

                foreach ($this->input('keywords') as $index => $rawKeyword) {
                    if (! is_string($rawKeyword)) {
                        continue;
                    }

                    $trimmed = trim($rawKeyword);
                    $normalized = mb_strtolower($trimmed);

                    if ($normalized === '') {
                        continue;
                    }

                    if (isset($seen[$normalized]) || Skill::withTrashed()->whereRaw('LOWER(name) = ?', [$normalized])->exists()) {
                        $validator->errors()->add(
                            "keywords.{$index}",
                            "คำพ้อง '{$trimmed}' ซ้ำกับรายการที่มีอยู่ในระบบแล้ว",
                        );
                    } else {
                        $seen[$normalized] = true;
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'กรุณากรอกชื่อทักษะ',
            'name.string' => 'ชื่อทักษะต้องเป็นข้อความ',
            'name.max' => 'ชื่อทักษะต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'skill_category_id.required' => 'กรุณาเลือกหมวดหมู่ทักษะ',
            'skill_category_id.integer' => 'กรุณาเลือกหมวดหมู่ทักษะ',
            'skill_category_id.exists' => 'กรุณาเลือกหมวดหมู่ทักษะ',
            'description.string' => 'คำอธิบายต้องเป็นข้อความ',
            'description.max' => 'คำอธิบายต้องมีความยาวไม่เกิน 2,000 ตัวอักษร',
            'keywords.array' => 'รูปแบบรายการคำพ้องไม่ถูกต้อง',
            'keywords.max' => 'ระบุคำพ้องได้สูงสุด 20 รายการ',
            'keywords.*.required' => 'คำพ้องต้องไม่ว่างและไม่เกิน 255 ตัวอักษร',
            'keywords.*.string' => 'คำพ้องต้องเป็นข้อความ',
            'keywords.*.max' => 'คำพ้องต้องไม่ว่างและไม่เกิน 255 ตัวอักษร',
        ];
    }
}
