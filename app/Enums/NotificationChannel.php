<?php

namespace App\Enums;

enum NotificationChannel: string
{
    case EMAIL = 'EMAIL';
    case IN_APP = 'IN_APP';
    case PUSH = 'PUSH'; // Notifikasi push (jika diimplementasikan)
    case ALL = 'ALL'; // EMAIL + PUSH
}
