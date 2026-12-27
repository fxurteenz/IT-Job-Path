<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\ApprovalStatus;
use App\Models\JobRole;
use App\Models\Skill;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class MapTermRequest extends FormRequest
{
    private JobRole|Skill|null $sourceTerm = null;

    public function sourceTerm(): JobRole|Skill
    {
        if ($this->sourceTerm !== null) {
            return $this->sourceTerm;
        }

        $modelClass = $this->isSkillDomain() ? Skill::class : JobRole::class;
        $termId = (int) ($this->route('skill') ?? $this->route('jobRole'));

        return $this->sourceTerm = $modelClass::query()
            ->whereIn('status', [ApprovalStatus::Pending, ApprovalStatus::Approved])
            ->findOrFail($termId);
    }

    public function authorize(): bool
    {
        if ($this->user()?->isAdmin() !== true) {
            return false;
        }

        $source = $this->sourceTerm();

        if ($this->input('mode') === 'promote_canonical' && $source->status !== ApprovalStatus::Pending) {
            abort(409, 'ตั้งเป็นรายการกลางใหม่ได้เฉพาะคำใหม่ที่รอจัดกลุ่มเท่านั้น');
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isSkill = $this->isSkillDomain();
        $modelClass = $isSkill ? Skill::class : JobRole::class;
        $table = $isSkill ? 'skills' : 'job_roles';
        $categoryField = $isSkill ? 'skill_category_id' : 'job_role_category_id';
        $categoryTable = $isSkill ? 'skill_categories' : 'job_role_categories';
        $entityLabel = $isSkill ? 'ทักษะ' : 'ตำแหน่งงาน';
        $source = $this->sourceTerm();

        $rules = [
            'mode' => ['required', 'string', Rule::in(['promote_canonical', 'map_keyword'])],
        ];

        if ($this->input('mode') === 'promote_canonical') {
            $rules['name'] = [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($modelClass, $source, $entityLabel): void {
                    $normalized = mb_strtolower(trim((string) $value));
                    if ($normalized === '') {
                        return;
                    }

                    $exists = $modelClass::withTrashed()
                        ->whereKeyNot($source->id)
                        ->whereRaw('LOWER(name) = ?', [$normalized])
                        ->exists();

                    if ($exists) {
                        $fail("ชื่อ{$entityLabel}นี้มีอยู่ในระบบแล้ว");
                    }
                },
            ];
            $rules[$categoryField] = ['required', 'integer', "exists:{$categoryTable},id"];
            $rules['description'] = ['nullable', 'string', 'max:2000'];
        } elseif ($this->input('mode') === 'map_keyword') {
            $rules['canonical_id'] = [
                'required',
                'integer',
                Rule::exists($table, 'id')
                    ->where('status', ApprovalStatus::Approved->value)
                    ->whereNull('canonical_id')
                    ->whereNull('deleted_at')
                    ->whereNot('id', (string) $source->id),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $isSkill = $this->isSkillDomain();
        $entityLabel = $isSkill ? 'ทักษะ' : 'ตำแหน่งงาน';
        $categoryLabel = $isSkill ? 'หมวดหมู่ทักษะ' : 'หมวดหมู่สายงาน';
        $categoryField = $isSkill ? 'skill_category_id' : 'job_role_category_id';

        return [
            'mode.required' => 'กรุณาระบุรูปแบบการจัดกลุ่มให้ถูกต้อง',
            'mode.string' => 'กรุณาระบุรูปแบบการจัดกลุ่มให้ถูกต้อง',
            'mode.in' => 'กรุณาระบุรูปแบบการจัดกลุ่มให้ถูกต้อง',
            'name.string' => "ชื่อ{$entityLabel}ต้องเป็นข้อความ",
            'name.max' => "ชื่อ{$entityLabel}ต้องมีความยาวไม่เกิน 255 ตัวอักษร",
            "{$categoryField}.required" => "กรุณาเลือก{$categoryLabel}",
            "{$categoryField}.integer" => "กรุณาเลือก{$categoryLabel}",
            "{$categoryField}.exists" => "กรุณาเลือก{$categoryLabel}",
            'description.string' => 'คำอธิบายต้องเป็นข้อความ',
            'description.max' => 'คำอธิบายต้องมีความยาวไม่เกิน 2,000 ตัวอักษร',
            'canonical_id.required' => "กรุณาเลือกรายการกลาง{$entityLabel}ปลายทางที่ถูกต้อง",
            'canonical_id.integer' => "กรุณาเลือกรายการกลาง{$entityLabel}ปลายทางที่ถูกต้อง",
            'canonical_id.exists' => "กรุณาเลือกรายการกลาง{$entityLabel}ปลายทางที่ถูกต้อง",
        ];
    }

    private function isSkillDomain(): bool
    {
        return $this->routeIs('api.v1.admin.skills.*');
    }
}
