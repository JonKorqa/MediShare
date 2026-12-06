<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacy extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'license_no', 'address', 'latitude', 'longitude', 'is_active'];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float', 'is_active' => 'boolean'];

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function shortageRequests(): HasMany
    {
        return $this->hasMany(ShortageRequest::class);
    }
}
