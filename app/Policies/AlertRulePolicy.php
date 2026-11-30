<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\TenantResourcePolicy;

class AlertRulePolicy extends TenantResourcePolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct()
    {
        //
    }
}
