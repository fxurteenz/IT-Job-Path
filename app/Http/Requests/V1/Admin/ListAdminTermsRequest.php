<?php

namespace App\Http\Requests\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListAdminTermsRequest extends FormRequest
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
            'group' => ['nullable', 'string', Rule::in(['canonical', 'unmapped'])],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'group.string' => 'กลุ่มข้อมูลต้องเป็นข้อความ',
            'group.in' => 'กลุ่มข้อมูลที่ต้องการแสดงไม่ถูกต้อง',
            'category_id.integer' => 'รหัสหมวดหมู่ต้องเป็นจำนวนเต็ม',
            'category_id.min' => 'รหัสหมวดหมู่ไม่ถูกต้อง',
            'q.string' => 'คำค้นต้องเป็นข้อความ',
            'q.max' => 'คำค้นต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'page.integer' => 'เลขหน้าต้องเป็นจำนวนเต็ม',
            'page.min' => 'เลขหน้าต้องไม่น้อยกว่า 1',
            'per_page.integer' => 'จำนวนรายการต่อหน้าต้องเป็นจำนวนเต็ม',
            'per_page.between' => 'จำนวนรายการต่อหน้าต้องอยู่ระหว่าง 1 ถึง 50',
        ];
    }
}
