<?php

namespace App\Enums;

enum UserRole: string
{
    // Digunakan untuk Role User

    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Runner = 'runner';

}
