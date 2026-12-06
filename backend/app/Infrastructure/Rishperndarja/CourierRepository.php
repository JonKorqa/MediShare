<?php

namespace App\Infrastructure\Rishperndarja;

use App\Models\Courier;

class CourierRepository
{
    public function find(int $id): Courier
    {
        return Courier::findOrFail($id);
    }
}
