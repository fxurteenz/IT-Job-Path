<?php

namespace App\Http\Requests\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveJobRoleCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('job_role_categories')->ignore($this->route('jobRoleCategory')?->id)],
            'sort_order' => ['nullable', 'integer', 'between:0,9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'กรุณาระบุชื่อหมวดหมู่',
            'name.string' => 'ชื่อหมวดหมู่ต้องเป็นข้อความ',
            'name.max' => 'ชื่อหมวดหมู่ต้องไม่เกิน 255 ตัวอักษร',
            'name.unique' => 'ชื่อหมวดหมู่นี้ถูกใช้งานแล้ว',
            'sort_order.integer' => 'ลำดับต้องเป็นจำนวนเต็ม',
            'sort_order.between' => 'ลำดับต้องอยู่ระหว่าง 0 ถึง 9999',
        ];
    }
}
