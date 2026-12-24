<?php

namespace App\Enums;

enum DonationStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function isEditable(): bool
    {
        return $this === self::Available;
    }
}