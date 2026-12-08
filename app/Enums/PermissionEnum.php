<?php

namespace App\Enums;

enum PermissionEnum
{
    use Enum;

    case VisitIndex;
    case Slide;
    case Link;
    case Employer;
    case Project;
    case Statement;
    case UserIndex;
    case UserManager;
    case Payslip;
}
