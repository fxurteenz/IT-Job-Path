<?php

namespace App\Http\Requests\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveJobRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $name = ['required', 'string', 'max:255', Rule::unique('job_roles', 'name')->ignore($this->route('jobRole')?->id)];
        $fields = [
            'name' => $name,
            'job_role_category_id' => ['required', 'integer', 'exists:job_role_categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];

        return match ($this->route()->getActionMethod()) {
            'index' => [
                'group' => ['sometimes', 'in:canonical,unmapped'],
                'q' => ['nullable', 'string', 'max:255'],
                'category_id' => ['sometimes', 'integer', 'min:1'],
                'page' => ['sometimes', 'integer', 'min:1'],
                'per_page' => ['sometimes', 'integer', 'between:1,50'],
            ],
            'map' => ['mode' => ['required', 'in:promote_canonical,map_keyword']]
                + ($this->input('mode') === 'promote_canonical'
                    ? ['name' => ['sometimes', ...$name]] + $fields
                    : ['canonical_id' => ['required', 'integer', 'min:1']]),
            'addKeyword' => ['name' => ['required', 'string', 'max:255', 'unique:job_roles,name']],
            'swap' => ['keyword_id' => ['required', 'integer', 'min:1']],
            'store' => $fields + [
                'keywords' => ['nullable', 'array', 'list', 'max:20'],
                'keywords.*' => [
                    'bail', 'required', 'string', 'max:255', 'distinct:ignore_case', 'unique:job_roles,name',
                    function ($attribute, $value, $fail) {
                        $primary = $this->input('name');
                        if (is_string($primary) && mb_strtolower($value) === mb_strtolower($primary)) {
                            $fail('คำพ้องต้องไม่ซ้ำกับชื่อตำแหน่งหลัก');
                        }
                    },
                ],
            ],
            'update' => $fields + ['keywords' => ['prohibited']],
        };
    }

    public function messages(): array
    {
        return [
            '*.required' => 'กรุณาระบุข้อมูลให้ครบถ้วน',
            '*.integer' => 'กรุณาระบุจำนวนเต็ม',
            '*.string' => 'กรุณาระบุข้อความ',
            '*.min' => 'ค่าที่ระบุต่ำเกินไป',
            '*.max' => 'ข้อมูลเกินขนาดที่กำหนด',
            '*.in' => 'ตัวเลือกไม่ถูกต้อง',
            '*.unique' => 'ชื่อนี้ถูกใช้งานแล้ว',
            '*.exists' => 'ไม่พบหมวดหมู่ที่เลือก',
            '*.between' => 'จำนวนต่อหน้าต้องอยู่ระหว่าง 1 ถึง 50',
            'keywords.array' => 'กรุณาระบุรายการคำพ้อง',
            'keywords.list' => 'รูปแบบรายการคำพ้องไม่ถูกต้อง',
            'keywords.prohibited' => 'กรุณาแก้ไขคำพ้องผ่านเมนูจัดการคำพ้อง',
            'keywords.*.distinct' => 'คำพ้องซ้ำกัน',
            'keywords.*.unique' => 'คำพ้องนี้ถูกใช้งานแล้ว',
            'keywords.*.required' => 'กรุณาระบุคำพ้อง',
            'keywords.*.max' => 'คำพ้องต้องไม่เกิน 255 ตัวอักษร',
            'keywords.*.string' => 'คำพ้องต้องเป็นข้อความ',
        ];
    }
}
