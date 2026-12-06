<?php

namespace App\Console\Commands;

use App\Application\Inventari\ExpiryMonitor;
use Illuminate\Console\Command;

class CheckExpiry extends Command
{
    protected $signature = 'medishare:check-expiry';

    protected $description = 'Kontrollon seritë që i afrohen skadimit dhe krijon ofertat e tepricës';

    public function handle(ExpiryMonitor $monitor): int
    {
        $r = $monitor->run();
        $this->info("Afër skadimit: {$r['near_expiry']}, të skaduara: {$r['expired']}, oferta të reja: {$r['offers']}");

        return self::SUCCESS;
    }
}
