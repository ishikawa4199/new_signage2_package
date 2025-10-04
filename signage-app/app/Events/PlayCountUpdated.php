<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PlayCountUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $advertisementId;
    public $actualPlayCount;
    public $scheduledPlayCount;

    /**
     * Create a new event instance.
     */
    public function __construct($advertisementId, $actualPlayCount, $scheduledPlayCount)
    {
        $this->advertisementId = $advertisementId;
        $this->actualPlayCount = $actualPlayCount;
        $this->scheduledPlayCount = $scheduledPlayCount;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('admin.advertisements'),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'play-count.updated';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'advertisement_id' => $this->advertisementId,
            'actual_play_count' => $this->actualPlayCount,
            'scheduled_play_count' => $this->scheduledPlayCount,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
