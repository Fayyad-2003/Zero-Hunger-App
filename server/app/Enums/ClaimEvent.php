<?php

namespace App\Enums;

enum ClaimEvent: string
{
    case Claimed = 'claimed';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Released = 'released';
}
