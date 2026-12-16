<?php

namespace App\Enums;

enum ProjectTypeEnum
{
    use Enum;

    case StudiesDesign;
    case SiteSupervision;
    case HighSupervision;
    case Geotechnics;
    case Laboratory;
    case Miscellaneous;
}
