<?php

namespace App\Policies;

use App\Enums\ApprovalStatus;
use App\Models\JobPosting;
use App\Models\User;

final class JobPostingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isEmployer() && $user->company_id !== null;
    }

    public function view(User $user, JobPosting $posting): bool
    {
        return $this->viewAny($user) && $user->company_id === $posting->company_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && in_array($user->company?->status, [
            ApprovalStatus::Approved,
            ApprovalStatus::Pending,
        ], true);
    }

    public function update(User $user, JobPosting $posting): bool
    {
        return $this->view($user, $posting) && $this->create($user);
    }

    public function submit(User $user, ?JobPosting $posting = null): bool
    {
        return $this->viewAny($user)
            && ($posting === null || $this->view($user, $posting))
            && $user->company?->status === ApprovalStatus::Approved;
    }

    public function withdraw(User $user, JobPosting $posting): bool
    {
        return $this->update($user, $posting);
    }

    public function close(User $user, JobPosting $posting): bool
    {
        return $this->submit($user, $posting);
    }

    public function delete(User $user, JobPosting $posting): bool
    {
        return $this->view($user, $posting);
    }
}
