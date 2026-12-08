<?php

namespace App\Enums;

enum StatementItemTypeEnum
{
    use Enum;

    case Studies;
    case SiteSupervision;
    case HighSupervision;
    case Laboratory;
    case Geotechnics;
    case Surveying;
    case Vehicle;
    case Miscellaneous;
}
