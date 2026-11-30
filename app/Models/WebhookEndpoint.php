<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class WebhookEndpoint extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id', 'tenant_id'];

    protected $hidden = ['secret'];

    protected $casts = ['events' => 'array', 'is_active' => 'boolean'];

    public function deliveries()
    {
        return $this->hasMany(WebhookDelivery::class);
    }
}
