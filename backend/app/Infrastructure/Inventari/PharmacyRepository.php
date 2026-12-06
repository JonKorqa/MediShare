<?php

namespace App\Infrastructure\Inventari;

use App\Models\Pharmacy;

class PharmacyRepository
{
    public function findActive(int $id): Pharmacy
    {
        return Pharmacy::where('is_active', true)->findOrFail($id);
    }
}
