<?php

namespace App\Actions\Auth;

use App\Models\User;

final class GetCurrentUser
{
    public function execute(User $user): User
    {
        return $user->loadMissing('company');
    }
}
