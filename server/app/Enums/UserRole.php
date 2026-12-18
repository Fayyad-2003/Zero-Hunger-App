<?php

namespace App\Enums;

enum UserRole: string
{
    case Donor = 'donor';
    case Volunteer = 'volunteer';
    case Recipient = 'recipient';
    case Admin = 'admin';
}