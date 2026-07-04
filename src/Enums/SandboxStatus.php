<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Enums;

enum SandboxStatus: string
{
    case Starting = 'starting';
    case Ready = 'ready';
    case Pausing = 'pausing';
    case Paused = 'paused';
    case Resuming = 'resuming';
    case Failed = 'failed';
    case Destroyed = 'destroyed';

    public function isTerminal(): bool
    {
        return $this === self::Failed || $this === self::Destroyed;
    }
}
