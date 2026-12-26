<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\JobPostingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListAdminJobPostingsRequest extends FormRequest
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
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    JobPostingStatus::Approved->value,
                    JobPostingStatus::Closed->value,
                    JobPostingStatus::Rejected->value,
                ]),
            ],
            'company_id' => ['nullable', 'integer', 'min:1'],
            'job_role_id' => ['nullable', 'integer', 'min:1'],
            'mapping' => ['nullable', 'string', Rule::in(['counted', 'pending_mapping'])],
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
            'status.string' => 'สถานะประกาศงานต้องเป็นข้อความ',
            'status.in' => 'สถานะประกาศงานที่ต้องการกรองไม่ถูกต้อง',
            'company_id.integer' => 'รหัสบริษัทต้องเป็นจำนวนเต็ม',
            'company_id.min' => 'รหัสบริษัทไม่ถูกต้อง',
            'job_role_id.integer' => 'รหัสตำแหน่งงานต้องเป็นจำนวนเต็ม',
            'job_role_id.min' => 'รหัสตำแหน่งงานไม่ถูกต้อง',
            'mapping.string' => 'เงื่อนไขการจัดกลุ่มต้องเป็นข้อความ',
            'mapping.in' => 'เงื่อนไขการจัดกลุ่มที่ต้องการกรองไม่ถูกต้อง',
            'q.string' => 'คำค้นต้องเป็นข้อความ',
            'q.max' => 'คำค้นต้องมีความยาวไม่เกิน 255 ตัวอักษร',
            'page.integer' => 'เลขหน้าต้องเป็นจำนวนเต็ม',
            'page.min' => 'เลขหน้าต้องไม่น้อยกว่า 1',
            'per_page.integer' => 'จำนวนรายการต่อหน้าต้องเป็นจำนวนเต็ม',
            'per_page.between' => 'จำนวนรายการต่อหน้าต้องอยู่ระหว่าง 1 ถึง 50',
        ];
    }
}
