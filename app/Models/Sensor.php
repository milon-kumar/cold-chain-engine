<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Sensor extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id', 'tenant_id'];

    protected $casts = ['last_seen_at' => 'datetime', 'is_offline' => 'boolean'];

    public function alertRules()
    {
        return $this->hasMany(AlertRule::class);
    }
}
