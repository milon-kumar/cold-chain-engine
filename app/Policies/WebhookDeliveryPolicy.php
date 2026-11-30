<?php

namespace App\Policies;

use App\Models\User;

class WebhookDeliveryPolicy
{
    public function resend(User $user, $model): bool
    {
        return $user->isOwner();
    }
}
