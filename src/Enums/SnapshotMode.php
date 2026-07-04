<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Enums;

enum SnapshotMode: string
{
    case Manual = 'manual';
    case Automatic = 'automatic';
}
