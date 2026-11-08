<?php

namespace App\Enums;

enum RefundStatus: string
{
    case PENDING = 'PENDING'; // menunggu persetujuan
    case APPROVED = 'APPROVED'; // disetujui
    case REJECTED = 'REJECTED'; // ditolak
    case REFUNDED = 'REFUNDED'; // diberikan pengembalian dana
}
