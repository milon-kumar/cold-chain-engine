<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\TenantResourcePolicy;

class SensorPolicy extends TenantResourcePolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct()
    {
        //
    }
}
