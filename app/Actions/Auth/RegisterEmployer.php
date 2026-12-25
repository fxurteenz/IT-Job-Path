<?php

namespace App\Actions\Auth;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RegisterEmployer
{
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $slug = Str::slug($data['company_name']) ?: 'company';
            $company = Company::create([
                'name' => $data['company_name'],
                'slug' => substr($slug, 0, 228).'-'.Str::lower((string) Str::ulid()),
                'contact_phone' => $data['contact_phone'],
                'website' => $data['website'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => ApprovalStatus::Approved,
            ]);

            $user = $company->users()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::Employer,
            ]);

            DB::afterCommit(fn () => Cache::forget('public_overview'));

            return $user->setRelation('company', $company);
        });
    }
}
