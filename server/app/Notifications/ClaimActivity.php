<?php

namespace App\Notifications;

use App\Enums\ClaimEvent;
use App\Models\Claim;
use Illuminate\Notifications\Notification;

/**
 * One notification for every step of a claim. It stores facts, not
 * sentences: the client words the message from "event".
 */
class ClaimActivity extends Notification
{
    public function __construct(
        public Claim $claim,
        public ClaimEvent $event,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event->value,
            'claim_id' => $this->claim->id,
            'donation_id' => $this->claim->donation_id,
            'donation_title' => $this->claim->donation->title,
            'volunteer_name' => $this->claim->volunteer->name,
        ];
    }

    public function databaseType(object $notifiable): string
    {
        return 'claim-activity';
    }
}
