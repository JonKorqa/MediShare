<?php

namespace App\Domain\Rishperndarja\Matching;

use App\Domain\Rishperndarja\Urgency;

/**
 * Zgjedh strategjinë: kërkesat CRITICAL shkojnë te barnatorja më e afërt,
 * të tjerat sipas strategjisë së konfiguruar (config/medishare.php).
 */
class MatchingStrategyFactory
{
    public function __construct(private readonly string $default = 'nearest_expiry')
    {
    }

    public function for(Urgency $urgency): MatchingStrategy
    {
        if ($urgency === Urgency::CRITICAL) {
            return new ShortestDistance();
        }

        return $this->make($this->default);
    }

    public function make(string $name): MatchingStrategy
    {
        return match ($name) {
            'shortest_distance' => new ShortestDistance(),
            'nearest_expiry' => new NearestExpiryFirst(),
            default => throw new \InvalidArgumentException("Strategji e panjohur: {$name}"),
        };
    }
}
