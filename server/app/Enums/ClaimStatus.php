<?php

namespace App\Enums;

enum ClaimStatus: string
{
    case Active = 'active';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public static function open(): array
    {
        return [self::Active, self::PickedUp];
    }
}