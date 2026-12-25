<?php

namespace App\Actions\Employer;

use App\Enums\ApprovalStatus;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\Skill;
use App\Models\User;
use App\Support\SlugGenerator;
use Illuminate\Validation\ValidationException;

final class ResolvePostingTerms
{
    /**
     * Call inside the posting transaction after FormRequest validation.
     *
     * @param  array<string, mixed>  $data
     * @return array{job_role_id: int, raw_job_role_name: ?string, pivot: array<int, array{raw_skill_name: ?string, required_level: int, is_required: bool}>}
     */
    public function execute(User $user, array $data, ?JobPosting $existing = null): array
    {
        [$role, $rawRole] = $this->resolve(JobRole::class, $data, 'job_role', '', $user);
        if ($rawRole === null && (int) $existing?->job_role_id === (int) $role->id) {
            $rawRole = $existing?->raw_job_role_name;
        }

        $previous = $existing?->skills()->withTrashed()->get()->keyBy('id');
        $pivot = [];

        foreach ($data['skills'] ?? [] as $i => $item) {
            $prefix = "skills.{$i}.";
            [$skill, $rawSkill] = $this->resolve(Skill::class, $item, 'skill', $prefix, $user);
            $id = (int) $skill->id;
            if (isset($pivot[$id])) {
                $field = $prefix.($rawSkill === null ? 'skill_id' : 'skill_name');
                throw ValidationException::withMessages([$field => ['ไม่สามารถระบุทักษะซ้ำกันได้']]);
            }

            $pivot[$id] = [
                'raw_skill_name' => $rawSkill ?? $previous?->get($id)?->pivot?->raw_skill_name,
                'required_level' => (int) $item['required_level'],
                'is_required' => (bool) $item['is_required'],
            ];
        }

        return [
            'job_role_id' => (int) $role->id,
            'raw_job_role_name' => $rawRole,
            'pivot' => $pivot,
        ];
    }

    /**
     * @param  class-string<JobRole|Skill>  $model
     * @param  array<string, mixed>  $input
     * @return array{0: JobRole|Skill, 1: ?string}
     */
    private function resolve(string $model, array $input, string $key, string $prefix, User $user): array
    {
        $id = $input[$key.'_id'] ?? null;
        $name = trim($input[$key.'_name'] ?? '');
        $field = $prefix.$key.($id === null ? '_name' : '_id');

        if (($id === null && $name === '') || ($id !== null && $name !== '')) {
            throw ValidationException::withMessages([$field => ['กรุณาระบุรหัสหรือชื่ออย่างใดอย่างหนึ่ง']]);
        }

        $query = $model::withTrashed()->lockForUpdate();
        $term = $id === null
            ? $query->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first()
            : $query->whereKey($id)->first();

        if ($term !== null) {
            if ($term->trashed() || $term->status === ApprovalStatus::Rejected) {
                $label = $id === null ? $name : $term->name;
                throw ValidationException::withMessages([
                    $field => ["คำว่า '{$label}' ไม่อนุญาตให้ใช้งานหรือถูกปิดใช้งานแล้ว กรุณาระบุคำอื่น"],
                ]);
            }

            return [$term, $id === null ? $name : null];
        }

        if ($id !== null) {
            throw ValidationException::withMessages([$field => ['ไม่พบรายการที่เลือก']]);
        }

        $isRole = $model === JobRole::class;
        $categoryKey = $isRole ? 'job_role_category_id' : 'skill_category_id';
        $term = $model::create([
            'name' => $name,
            'slug' => SlugGenerator::generate($model, $name, $isRole ? 'job-role' : 'skill'),
            'status' => ApprovalStatus::Pending,
            'canonical_id' => null,
            $categoryKey => null,
            'requested_by' => $user->id,
        ]);

        return [$term, $name];
    }
}
