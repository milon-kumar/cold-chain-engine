<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToTenant;

class Alert extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id', 'tenant_id'];

    protected $casts = ['started_at' => 'datetime', 'resolved_at' => 'datetime'];
    protected $appends = ['state'];

    public function sensor()
    {
        return $this->belongsTo(Sensor::class);
    }

    public function rule()
    {
        return $this->belongsTo(AlertRule::class, 'alert_rule_id');
    }

    public function getStateAttribute(): string
    {
        return $this->resolved_at ? 'RESOLVED' : 'ALERTING';
    }
}
