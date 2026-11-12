<?php

namespace App\Enums;

enum NotificationRelatedType: string
{
    case REGISTRATION = 'REGISTRATION';
    case TRANSACTION = 'TRANSACTION';
    case REFUND_REQUEST = 'REFUND_REQUEST';
    case CATEGORY_CHANGE_REQUEST = 'CATEGORY_CHANGE_REQUEST';
    case EVENT = 'EVENT';
}
