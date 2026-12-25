<?php

namespace App\Enums;

enum ClaimCancelReason: string
{
    case Volunteer = 'volunteer';
    case Timeout = 'timeout';
}
