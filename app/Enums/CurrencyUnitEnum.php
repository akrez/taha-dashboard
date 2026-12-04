<?php

namespace App\Enums;

enum CurrencyUnitEnum
{
    use Enum;

    // ترتیب بر اساس حروف الفبای فارسی: پوند، درهم، دلار، یورو، یوان
    case GBP;
    case AED;
    case USD;
    case EUR;
    case CNY;
}
