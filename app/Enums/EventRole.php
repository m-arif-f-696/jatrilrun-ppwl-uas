<?php

namespace App\Enums;

enum EventRole: string
{
    case Leader = 'LEADER';
    case Edit = 'EDIT';
    case View = 'VIEW';
}
