<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = ['name', 'api_key_hash'];
    protected $hidden = ['api_key_hash'];

    public static function hashKey(string $key): string
    {
        return hash('sha256', $key);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function sensors(): HasMany
    {
        return $this->hasMany(Sensor::class);
    }
}
