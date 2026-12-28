<?php

namespace App\Actions\Admin\JobRoles;

use App\Models\JobRole;
use Illuminate\Support\Facades\DB;

final class DeleteAdminJobRole
{
    public function execute(JobRole $role): void
    {
        DB::transaction(function () use ($role) {
            $role = JobRoleSupport::canonical($role->id);
            $role->keywords()->delete();
            $role->delete();
        });
        JobRoleSupport::refreshStats($role->id);
    }
}
