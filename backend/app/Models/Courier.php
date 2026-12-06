<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    protected $fillable = ['full_name', 'phone', 'vehicle_plate', 'has_cold_box'];

    protected $casts = ['has_cold_box' => 'boolean'];
}
