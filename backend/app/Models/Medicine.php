<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    protected $fillable = ['atc_code', 'name', 'form', 'strength', 'requires_cold_chain', 'is_controlled'];

    protected $casts = ['requires_cold_chain' => 'boolean', 'is_controlled' => 'boolean'];
}
