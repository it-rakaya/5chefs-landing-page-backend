<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class ReverbSmokeTest implements ShouldBroadcastNow
{
    public function __construct(public readonly string $testId) {}

    public static function enabled(): bool
    {
        return app()->environment('local', 'staging')
            && config('reverb.smoke_enabled') === true
            && config('broadcasting.default') === 'reverb';
    }

    public function broadcastWhen(): bool
    {
        return self::enabled();
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('reverb.smoke');
    }

    public function broadcastAs(): string
    {
        return 'reverb.smoke.received';
    }

    /** @return array{test_id: string} */
    public function broadcastWith(): array
    {
        return ['test_id' => $this->testId];
    }
}
