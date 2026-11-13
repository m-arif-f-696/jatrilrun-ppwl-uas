<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case QRIS = 'QRIS';
    case TRANSFER_BANK = 'TRANSFER_BANK';
}
