<?php

namespace App\Policies;

use App\Models\User;

class AlertPolicy extends TenantResourcePolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct()
    {
        //
    }
}
