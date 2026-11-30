<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AlertRule extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id', 'tenant_id', 'current_state', 'breach_started_at', 'last_processed_at'];

    protected $casts = [
        'threshold' => 'float',
        'breach_started_at' => 'datetime',
        'last_processed_at' => 'datetime',
    ];

    public function sensor()
    {
        return $this->belongsTo(Sensor::class);
    }
}
