<?php

namespace App\Enums;

enum CategoryChangeType: string
{
    //
    case UPGRADE = 'UPGRADE'; // Upgrade ke kategori yang lebih tinggi
    case DOWNGRADE = 'DOWNGRADE'; // Downgrade ke kategori yang lebih rendah
}
