<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case WAITING_PAYMENT = 'WAITING_PAYMENT';
    case WAITING_CONFIRMATION = 'WAITING_CONFIRMATION';
    case VERIFIED = 'VERIFIED';
    case REJECTED = 'REJECTED';
    case EXPIRED = 'EXPIRED';
    case CANCELLED = 'CANCELLED';
}
