<?php

namespace App\Enums;

enum RaceResultStatus: string
{
    //
    case FINISHED = 'FINISHED';
    case DNF = 'DNF';
    case DNS = 'DNS';
    case DSQ = 'DSQ';
}
