<?php

namespace App\Actions\Admin\JobRoles;

use App\Models\JobRole;
use App\Support\SlugGenerator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SaveAdminJobRole
{
    public function execute(array $data, int $adminId, ?JobRole $role = null): JobRole
    {
        return DB::transaction(function () use ($data, $adminId, $role) {
            $role = $role ? JobRoleSupport::canonical($role->id) : new JobRole;
            $this->save($role, $data, $adminId);
            foreach ($data['keywords'] ?? [] as $name) {
                AddJobRoleKeyword::create($role, $name, $adminId);
            }
            Cache::forget('public_overview');

            return JobRoleSupport::details($role);
        });
    }

    public function save(JobRole $role, array $data, int $adminId): void
    {
        $role->name = $data['name'] ?? $role->name;
        if ($role->isDirty('name')) {
            $role->slug = SlugGenerator::generate(JobRole::class, $role->name, 'job-role', $role->id);
        }
        $role->job_role_category_id = $data['job_role_category_id'];
        if (array_key_exists('description', $data)) {
            $role->description = $data['description'];
        }
        $role->fill(JobRoleSupport::review($adminId))->save();
        if ($role->wasChanged('job_role_category_id')) {
            $role->keywords()->update(['job_role_category_id' => $role->job_role_category_id]);
        }
    }
}
