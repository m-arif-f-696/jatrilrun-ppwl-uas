<?php

namespace App\Enums;

enum UserRole: string
{
    // Digunakan untuk Role User

    case SuperAdmin = 'superadmin';
    case Admin = 'admin';
    case Runner = 'runner';
}
