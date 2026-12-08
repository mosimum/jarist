<?php

namespace App\Enums;

enum FindingStatus: string
{
    case Open = 'open';
    case Fixing = 'fixing';
    case Fixed = 'fixed';
    case Ignored = 'ignored';
}
