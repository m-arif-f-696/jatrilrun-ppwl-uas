<?php

namespace App\Enums;

enum CategoryChangeStatus: string
{
    //
    case PENDING = 'PENDING'; // Menunggu persetujuan
    case APPROVED = 'APPROVED'; // Disetujui
    case REJECTED = 'REJECTED'; // Ditolak
}
