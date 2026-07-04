<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Enums;

enum DestroyTimeout: string
{
    case ThirtyMinutes = '30m';
    case OneHour = '1h';
    case ThreeHours = '3h';
    case SixHours = '6h';
    case TwelveHours = '12h';
    case EighteenHours = '18h';
}
