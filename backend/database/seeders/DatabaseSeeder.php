<?php

namespace Database\Seeders;

use App\Domain\Inventari\ExpiryPolicy;
use App\Models\Courier;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\StockBatch;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Barnatore demo në Prishtinë dhe afër saj (koordinata të përafërta)
        $a = Pharmacy::create(['name' => 'Barnatorja Qendra', 'license_no' => 'BR-1001', 'address' => 'Rr. Nënë Tereza, Prishtinë', 'latitude' => 42.6629, 'longitude' => 21.1655]);
        $b = Pharmacy::create(['name' => 'Barnatorja Dardania', 'license_no' => 'BR-1002', 'address' => 'Dardania, Prishtinë', 'latitude' => 42.6550, 'longitude' => 21.1520]);
        $c = Pharmacy::create(['name' => 'Barnatorja Fushë Kosovë', 'license_no' => 'BR-1003', 'address' => 'Fushë Kosovë', 'latitude' => 42.6390, 'longitude' => 21.0960]);
        $d = Pharmacy::create(['name' => 'Barnatorja Podujevë', 'license_no' => 'BR-1004', 'address' => 'Podujevë', 'latitude' => 42.9106, 'longitude' => 21.1930]);

        $insulin = Medicine::create(['atc_code' => 'A10AE04', 'name' => 'Insulin glargine 100 IU/ml', 'form' => 'injeksion', 'strength' => '100 IU/ml', 'requires_cold_chain' => true]);
        $amox = Medicine::create(['atc_code' => 'J01CA04', 'name' => 'Amoxicillin', 'form' => 'kapsula', 'strength' => '500 mg']);
        $para = Medicine::create(['atc_code' => 'N02BE01', 'name' => 'Paracetamol', 'form' => 'tableta', 'strength' => '500 mg']);
        $tram = Medicine::create(['atc_code' => 'N02AX02', 'name' => 'Tramadol', 'form' => 'kapsula', 'strength' => '50 mg', 'is_controlled' => true]);

        $batch = function (Pharmacy $p, Medicine $m, string $lot, int $qty, int $days) {
            $expiry = now()->addDays($days);
            StockBatch::create([
                'pharmacy_id' => $p->id, 'medicine_id' => $m->id, 'lot_number' => $lot,
                'quantity' => $qty, 'reserved_qty' => 0, 'expiry_date' => $expiry->toDateString(),
                'status' => ExpiryPolicy::initialStatus($expiry, now()),
            ]);
        };

        $batch($a, $insulin, 'LNT-24A11', 12, 45);   // afër skadimit -> ofertë
        $batch($c, $insulin, 'LNT-24B07', 6, 30);
        $batch($d, $insulin, 'LNT-25C02', 20, 200);
        $batch($a, $amox, 'AMX-8812', 40, 70);
        $batch($b, $para, 'PCM-5531', 100, 300);
        $batch($a, $tram, 'TRM-0091', 30, 40);       // i kontrolluar -> nuk ofrohet kurrë
        $batch($c, $amox, 'AMX-9004', 15, 10);       // < 14 ditë -> nuk ofrohet

        Courier::create(['full_name' => 'Arben Gashi', 'phone' => '044 111 222', 'vehicle_plate' => '01-123-AB', 'has_cold_box' => true]);
        Courier::create(['full_name' => 'Driton Krasniqi', 'phone' => '049 333 444', 'vehicle_plate' => '01-456-CD', 'has_cold_box' => false]);
    }
}
