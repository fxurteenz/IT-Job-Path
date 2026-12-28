<?php

namespace App\Actions\Admin\JobRoles;

use App\Models\JobRole;
use App\Support\SlugGenerator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class AddJobRoleKeyword
{
    public function execute(int $roleId, string $name, int $adminId): JobRole
    {
        return DB::transaction(function () use ($roleId, $name, $adminId) {
            $role = JobRoleSupport::canonical($roleId);
            self::create($role, $name, $adminId);
            Cache::forget('public_overview');

            return JobRoleSupport::details($role);
        });
    }

    public static function create(JobRole $role, string $name, int $adminId): void
    {
        $role->keywords()->create(['name' => $name,
            'slug' => SlugGenerator::generate(JobRole::class, $name, 'job-role'),
            'job_role_category_id' => $role->job_role_category_id] + JobRoleSupport::review($adminId));
    }
}
