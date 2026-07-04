<?php

declare(strict_types=1);

namespace Zeevx\BrimbleSandbox\Enums;

enum SandboxEgressMode: string
{
    case Open = 'open';

    case Restricted = 'restricted';

    case DenyAll = 'deny_all';
}
