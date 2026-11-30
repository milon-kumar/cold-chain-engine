<?php

namespace App\Policies;

use App\Models\User;

class WebhookDeliveryPolicy extends TenantResourcePolicy
{
    public function resend(User $user, $model): bool
    {
        return $user->isOwner();
    }
}
