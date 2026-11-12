<?php

namespace App\Enums;

enum TransactionDirection: string
{
    case IN = 'IN';   // Pemasukan
    case OUT = 'OUT'; // Pengeluaran (Refund)

}
