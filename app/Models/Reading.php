<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Reading extends Model
{
    use BelongsToTenant;

    const UPDATED_AT = null;

    protected $guarded = ['id', 'tenant_id'];

    protected $casts = ['recorded_at' => 'datetime', 'value' => 'float'];
}
