<?php

namespace App\Http\Requests\V1\Admin;

use App\Models\JobRole;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

final class SaveJobRoleRequest extends FormRequest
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
        $ignoreId = $this->route('jobRole')?->id;

        $rules = [
            'name' => [
                'bail', 'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($ignoreId): void {
                    $normalized = mb_strtolower(trim((string) $value));
                    if ($normalized === '') {
                        return;
                    }

                    $query = JobRole::withTrashed()->whereRaw('LOWER(name) = ?', [$normalized]);
                    if ($ignoreId !== null) {
                        $query->whereKeyNot($ignoreId);
                    }

                    if ($query->exists()) {
                        $fail('ชื่อตำแหน่งงานนี้มีอยู่ในระบบแล้ว');
                    }
                },
            ],
            'job_role_category_id' => ['required', 'integer', 'exists:job_role_categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->isMethod('POST')) {
            $rules['keywords'] = ['nullable', 'array', 'list', 'max:20'];
            $rules['keywords.*'] = ['required', 'string', 'max:255'];
        }

        if ($this->isMethod('PUT')) {
            $rules['keywords'] = ['prohibited'];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->isMethod('POST') || ! is_array($this->input('keywords'))) {
                    return;
                }

                $keywords = $this->input('keywords');
                $names = array_map(fn (string $name) => mb_strtolower(trim($name)), $keywords);
                $existing = JobRole::withTrashed()
                    ->whereIn(DB::raw('LOWER(name)'), $names)
                    ->pluck('name');
                $seen = $existing->mapWithKeys(fn ($name) => [mb_strtolower($name) => true])->all();
                $seen[mb_strtolower(trim($this->input('name')))] = true;

                foreach ($names as $index => $normalized) {
                    if (isset($seen[$normalized])) {
                        $validator->errors()->add(
                            "keywords.{$index}",
                            "คำพ้อง '{$keywords[$index]}' ซ้ำกับรายการที่มีอยู่ในระบบแล้ว",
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
            'name.required' => 'กรุณากรอกชื่อตำแหน่งงาน',
            'name.string' => 'ชื่อตำแหน่งงานต้องเป็นข้อความ',
            'name.max' => 'ชื่อตำแหน่งงานต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'job_role_category_id.required' => 'กรุณาเลือกหมวดหมู่ตำแหน่งงาน',
            'job_role_category_id.integer' => 'กรุณาเลือกหมวดหมู่ตำแหน่งงาน',
            'job_role_category_id.exists' => 'กรุณาเลือกหมวดหมู่ตำแหน่งงาน',
            'description.string' => 'คำอธิบายต้องเป็นข้อความ',
            'description.max' => 'คำอธิบายต้องมีความยาวไม่เกิน 2,000 ตัวอักษร',
            'keywords.prohibited' => 'กรุณาแก้ไขคำพ้องผ่านเมนูจัดการคำพ้อง',
            'keywords.list' => 'รูปแบบรายการคำพ้องไม่ถูกต้อง',
            'keywords.array' => 'รูปแบบรายการคำพ้องไม่ถูกต้อง',
            'keywords.max' => 'ระบุคำพ้องได้สูงสุด 20 รายการ',
            'keywords.*.required' => 'คำพ้องต้องไม่ว่างและไม่เกิน 255 ตัวอักษร',
            'keywords.*.string' => 'คำพ้องต้องเป็นข้อความ',
            'keywords.*.max' => 'คำพ้องต้องไม่ว่างและไม่เกิน 255 ตัวอักษร',
        ];
    }
}
