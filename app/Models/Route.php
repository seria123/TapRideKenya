<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Route extends Model
{
    protected $table = 'routes';

    protected $fillable = ['code', 'name', 'default_fare_kes', 'is_active'];

    protected function casts(): array
    {
        return ['default_fare_kes' => 'integer', 'is_active' => 'boolean'];
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }
}
