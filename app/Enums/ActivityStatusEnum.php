<?php

namespace App\Enums;

enum ActivityStatusEnum
{
    use Enum;

    case InProgress;                        // جاری
    case FinalDelivery;                     // K1
    case TemporaryDelivery;                 // K2
    case TerminatedByEmployer;              // K3
    case TerminatedByContractorAndEmployer; // K4
    case TerminatedExploitedNotDelivered;   // K5
    case NotDelivered;                      // K6
}
