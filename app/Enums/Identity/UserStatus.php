<?php

declare(strict_types=1);

namespace App\Enums\Identity;

/**
 * Account lifecycle state. Persisted values are stable: never rename or reuse them.
 */
enum UserStatus: string
{
    case Active = 'active';
    case Deactivated = 'deactivated';
    case Suspended = 'suspended';
}
