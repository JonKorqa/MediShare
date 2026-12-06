<?php

namespace App\Infrastructure\Inventari;

use App\Models\Medicine;

class MedicineRepository
{
    public function findByAtc(string $atcCode): Medicine
    {
        return Medicine::where('atc_code', $atcCode)->firstOrFail();
    }
}
