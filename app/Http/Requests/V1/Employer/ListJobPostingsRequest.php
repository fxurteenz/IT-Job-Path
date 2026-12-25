<?php

namespace App\Http\Requests\V1\Employer;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListJobPostingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', JobPosting::class);
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(JobPostingStatus::class)->except([JobPostingStatus::Pending])],
            'q' => ['nullable', 'string'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ];
    }

    public function messages(): array
    {
        return [
            'status' => 'สถานะประกาศงานไม่ถูกต้อง',
            'q.string' => 'คำค้นต้องเป็นข้อความ',
            'page.integer' => 'เลขหน้าต้องเป็นจำนวนเต็ม',
            'page.min' => 'เลขหน้าต้องไม่น้อยกว่า 1',
            'per_page.integer' => 'จำนวนรายการต่อหน้าต้องเป็นจำนวนเต็ม',
            'per_page.between' => 'จำนวนรายการต่อหน้าต้องอยู่ระหว่าง 1 ถึง 50',
        ];
    }
}
