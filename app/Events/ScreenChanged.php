<?php

namespace App\Events;

use App\Domains\Ordering\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class ScreenChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    /** @param list<string> $channels */
    private function __construct(private readonly array $channels) {}

    public static function order(Order $order, bool $production = false): void
    {
        $prefix = 'outlet.'.$order->getAttribute('outlet_id').'.';
        $channels = [$prefix.'pos', 'guest-order.'.$order->getRouteKey()];

        if ($production) {
            $channels[] = $prefix.'kds';
            $channels[] = $prefix.'delivery';
        }

        self::dispatch($channels);
    }

    public static function catalog(int $outletId): void
    {
        self::dispatch(['outlet.'.$outletId.'.catalog']);
    }

    public static function approval(int $outletId): void
    {
        self::dispatch(['outlet.'.$outletId.'.manager', 'outlet.'.$outletId.'.pos']);
    }

    public static function cash(int $outletId): void
    {
        self::dispatch(['outlet.'.$outletId.'.pos', 'outlet.'.$outletId.'.manager']);
    }

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        return array_map(fn (string $name) => str_ends_with($name, '.catalog')
            ? new Channel($name)
            : new PrivateChannel($name), $this->channels);
    }

    public function broadcastAs(): string
    {
        return 'screen.changed';
    }

    /** @return array{} */
    public function broadcastWith(): array
    {
        return [];
    }
}
