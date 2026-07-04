<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Enums;

enum SnapshotStatus: string
{
    case Creating = 'creating';
    case Ready = 'ready';
    case Failed = 'failed';
}
