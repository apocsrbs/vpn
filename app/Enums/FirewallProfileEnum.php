<?php

namespace App\Enums;

enum FirewallProfileEnum: string
{
    case Isolated = 'isolated';
    case FullAccess = 'full_access';
    case Management = 'management';

    public function label(): string
    {
        return match ($this) {
            self::Isolated => 'Isolated',
            self::FullAccess => 'Full Access',
            self::Management => 'Management',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Isolated => 'Internet access only; cannot reach other VPN clients or the server subnet.',
            self::FullAccess => 'Full access to internet and other VPN clients.',
            self::Management => 'Unrestricted access including the server subnet.',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Isolated => 'yellow',
            self::FullAccess => 'green',
            self::Management => 'red',
        };
    }
}
