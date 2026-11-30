<?php

namespace App\Policies;

use App\Models\User;

class WebhookEndpointPolicy extends TenantResourcePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function view(User $user, $model): bool
    {
        return $user->isOwner();
    }
}
