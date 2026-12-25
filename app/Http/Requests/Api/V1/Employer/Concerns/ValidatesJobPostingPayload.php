<?php

namespace App\Http\Requests\Api\V1\Employer\Concerns;

use App\Enums\ApprovalStatus;
use App\Enums\EmploymentType;
use App\Enums\SkillLevel;
use App\Enums\WorkMode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesJobPostingPayload
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function baseRules(): array
    {
        $isSubmit = $this->input('action') === 'submit';

        $salaryMaxRules = ['nullable', 'bail', 'integer', 'min:0'];

        if (
            $this->input('salary_min') !== null
            && $this->input('salary_min') !== ''
            && filter_var($this->input('salary_min'), FILTER_VALIDATE_INT) !== false
        ) {
            $salaryMaxRules[] = 'gte:salary_min';
        }

        return [
            'action' => ['required', 'string', Rule::in(['save_draft', 'submit'])],
            'title' => ['required', 'string', 'max:255'],
            'job_role_name' => ['bail', 'nullable', 'required_without:job_role_id', 'prohibits:job_role_id', 'string', 'max:255'],
            'job_role_id' => [
                'bail',
                'nullable',
                'required_without:job_role_name',
                'prohibits:job_role_name',
                'integer',
                Rule::exists('job_roles', 'id')
                    ->whereIn('status', [ApprovalStatus::Approved->value, ApprovalStatus::Pending->value])
                    ->whereNull('deleted_at'),
            ],
            'description' => ['required', 'string', 'max:10000'],
            'employment_type' => ['bail', 'required', Rule::enum(EmploymentType::class)],
            'work_mode' => ['bail', 'required', Rule::enum(WorkMode::class)],
            'location' => ['nullable', 'string', 'max:255'],
            'salary_min' => ['nullable', 'bail', 'integer', 'min:0'],
            'salary_max' => $salaryMaxRules,
            'positions' => ['bail', 'required', 'integer', 'min:1', 'max:999'],
            'skills' => $isSubmit
                ? ['bail', 'required', 'array', 'min:1', 'max:15']
                : ['nullable', 'bail', 'array', 'max:15'],
            'skills.*' => ['bail', 'required', 'array'],
            'skills.*.skill_name' => ['bail', 'nullable', 'required_without:skills.*.skill_id', 'prohibits:skills.*.skill_id', 'string', 'max:255'],
            'skills.*.skill_id' => [
                'bail',
                'nullable',
                'required_without:skills.*.skill_name',
                'prohibits:skills.*.skill_name',
                'integer',
                'distinct',
                Rule::exists('skills', 'id')
                    ->whereIn('status', [ApprovalStatus::Approved->value, ApprovalStatus::Pending->value])
                    ->whereNull('deleted_at'),
            ],
            'skills.*.required_level' => ['bail', 'required', 'integer', Rule::enum(SkillLevel::class)],
            'skills.*.is_required' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('action') !== 'submit') {
                return;
            }

            $skills = $this->input('skills');

            if (! is_array($skills) || $skills === []) {
                return;
            }

            $hasRequiredSkill = collect($skills)->contains(
                fn (mixed $item): bool => is_array($item)
                    && in_array($item['is_required'] ?? null, [true, 1, '1'], true),
            );

            if (! $hasRequiredSkill) {
                $validator->errors()->add(
                    'skills',
                    'ต้องมีทักษะจำเป็นอย่างน้อย 1 รายการก่อนเผยแพร่',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => 'กรุณาระบุการดำเนินการของประกาศงาน',
            'action.string' => 'รูปแบบการดำเนินการไม่ถูกต้อง',
            'action.in' => 'การดำเนินการต้องเป็นบันทึกฉบับร่าง (save_draft) หรือเผยแพร่ (submit) เท่านั้น',

            'title.required' => 'กรุณากรอกชื่อตำแหน่งงาน',
            'title.string' => 'ชื่อตำแหน่งงานต้องเป็นข้อความ',
            'title.max' => 'ชื่อตำแหน่งงานต้องไม่เกิน 255 ตัวอักษร',

            'job_role_name.required_without' => 'กรุณาเลือกจากรายการหรือพิมพ์ชื่อ',
            'job_role_name.string' => 'ชื่อต้องเป็นข้อความ',
            'job_role_name.max' => 'ชื่อยาวได้ไม่เกิน 255 ตัวอักษร',
            'job_role_name.prohibits' => 'กรุณาระบุชื่อหรือรหัสอย่างใดอย่างหนึ่ง',
            'job_role_id.prohibits' => 'กรุณาระบุชื่อหรือรหัสอย่างใดอย่างหนึ่ง',
            'job_role_id.required_without' => 'กรุณาเลือกกลุ่มตำแหน่งงาน',
            'job_role_id.integer' => 'รหัสกลุ่มตำแหน่งงานต้องเป็นจำนวนเต็ม',
            'job_role_id.exists' => 'กลุ่มตำแหน่งงานที่เลือกไม่ถูกต้องหรือยังไม่เปิดใช้งาน',

            'description.required' => 'กรุณากรอกรายละเอียดงาน',
            'description.string' => 'รายละเอียดงานต้องเป็นข้อความ',
            'description.max' => 'รายละเอียดงานต้องไม่เกิน 10,000 ตัวอักษร',

            'employment_type.required' => 'กรุณาเลือกรูปแบบการจ้างงาน',
            'employment_type.enum' => 'รูปแบบการจ้างงานไม่ถูกต้อง',

            'work_mode.required' => 'กรุณาเลือกรูปแบบสถานที่ทำงาน',
            'work_mode.enum' => 'รูปแบบสถานที่ทำงานไม่ถูกต้อง',

            'location.string' => 'สถานที่ปฏิบัติงานต้องเป็นข้อความ',
            'location.max' => 'สถานที่ปฏิบัติงานต้องไม่เกิน 255 ตัวอักษร',

            'salary_min.integer' => 'เงินเดือนขั้นต่ำต้องเป็นจำนวนเต็ม',
            'salary_min.min' => 'เงินเดือนขั้นต่ำต้องไม่ติดลบ',

            'salary_max.integer' => 'เงินเดือนขั้นสูงต้องเป็นจำนวนเต็ม',
            'salary_max.min' => 'เงินเดือนขั้นสูงต้องไม่ติดลบ',
            'salary_max.gte' => 'เงินเดือนขั้นสูงต้องไม่น้อยกว่าเงินเดือนขั้นต่ำ',

            'positions.required' => 'กรุณาระบุจำนวนอัตราที่เปิดรับ',
            'positions.integer' => 'จำนวนอัตราที่เปิดรับต้องเป็นจำนวนเต็ม',
            'positions.min' => 'จำนวนอัตราที่เปิดรับต้องมีอย่างน้อย 1 อัตรา',
            'positions.max' => 'จำนวนอัตราที่เปิดรับต้องไม่เกิน 999 อัตรา',

            'expires_at.string' => 'รูปแบบวันปิดรับสมัครต้องเป็น YYYY-MM-DD',
            'expires_at.date_format' => 'รูปแบบวันปิดรับสมัครต้องเป็น YYYY-MM-DD',
            'expires_at.after_or_equal' => 'วันปิดรับสมัครต้องเป็นวันนี้หรือวันในอนาคต',

            'skills.required' => 'กรุณาระบุทักษะที่ต้องการอย่างน้อย 1 รายการก่อนเผยแพร่',
            'skills.array' => 'ข้อมูลทักษะต้องอยู่ในรูปแบบรายการ',
            'skills.min' => 'กรุณาระบุทักษะที่ต้องการอย่างน้อย 1 รายการก่อนเผยแพร่',
            'skills.max' => 'สามารถระบุทักษะได้ไม่เกิน 15 รายการ',

            'skills.*.required' => 'ข้อมูลรายการทักษะไม่ถูกต้อง',
            'skills.*.array' => 'ข้อมูลรายการทักษะไม่ถูกต้อง',

            'skills.*.skill_name.required_without' => 'กรุณาเลือกจากรายการหรือพิมพ์ชื่อ',
            'skills.*.skill_name.string' => 'ชื่อต้องเป็นข้อความ',
            'skills.*.skill_name.max' => 'ชื่อยาวได้ไม่เกิน 255 ตัวอักษร',
            'skills.*.skill_name.prohibits' => 'กรุณาระบุชื่อหรือรหัสอย่างใดอย่างหนึ่ง',
            'skills.*.skill_id.prohibits' => 'กรุณาระบุชื่อหรือรหัสอย่างใดอย่างหนึ่ง',
            'skills.*.skill_id.required_without' => 'กรุณาเลือกทักษะ',
            'skills.*.skill_id.integer' => 'รหัสทักษะต้องเป็นจำนวนเต็ม',
            'skills.*.skill_id.distinct' => 'ไม่สามารถเลือกทักษะซ้ำกันในประกาศเดียวกันได้',
            'skills.*.skill_id.exists' => 'ทักษะที่เลือกไม่ถูกต้องหรือยังไม่เปิดใช้งาน',

            'skills.*.required_level.required' => 'กรุณาระบุระดับความเชี่ยวชาญของทักษะ',
            'skills.*.required_level.integer' => 'ระดับความเชี่ยวชาญต้องเป็นจำนวนเต็ม',
            'skills.*.required_level.enum' => 'ระดับความเชี่ยวชาญต้องอยู่ระหว่างระดับ 1 ถึง 5',

            'skills.*.is_required.required' => 'กรุณาระบุว่าทักษะนี้เป็นทักษะจำเป็นหรือไม่',
            'skills.*.is_required.boolean' => 'ค่าการระบุทักษะจำเป็นต้องเป็น true หรือ false เท่านั้น',
        ];
    }

    protected function failedAuthorization(): never
    {
        $message = 'บริษัทของคุณไม่ได้รับสิทธิ์ให้ดำเนินการสร้างหรือแก้ไขประกาศงาน';

        throw new AuthorizationException($message);
    }
}
