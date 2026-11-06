<?php

namespace App\Enums;

enum TransactionType: string
{
    case REGISTRATION = 'REGISTRATION';
    case CATEGORY_CHANGE = 'CATEGORY_CHANGE';
    case REFUND = 'REFUND';
}
