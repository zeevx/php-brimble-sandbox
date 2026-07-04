<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Enums;

enum DestroyReason: string
{
    case User = 'user';
    case IdleTtl = 'idle_ttl';
    case MaxLifetime = 'max_lifetime';
    case OneShotStopped = 'one_shot_stopped';
    case Failed = 'failed';
    case PausedTooLong = 'paused_too_long';
}
