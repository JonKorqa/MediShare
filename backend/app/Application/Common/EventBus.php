<?php

namespace App\Application\Common;

/**
 * Observer: modulet abonohen në ngjarje pa e njohur njëri-tjetrin.
 * Regjistrohet si singleton në AppServiceProvider.
 */
class EventBus
{
    public const BATCH_NEAR_EXPIRY = 'inventari.batch_near_expiry';
    public const TRANSFER_CONFIRMED = 'rishperndarja.transfer_confirmed';

    /** @var array<string, callable[]> */
    private array $listeners = [];

    /** @var array<int, array{event: string, payload: array}> */
    private array $published = [];

    public function subscribe(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    public function publish(string $event, array $payload = []): void
    {
        $this->published[] = ['event' => $event, 'payload' => $payload];

        foreach ($this->listeners[$event] ?? [] as $listener) {
            $listener($payload);
        }
    }

    /** Për teste dhe debug. */
    public function published(): array
    {
        return $this->published;
    }
}
