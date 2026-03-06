<?php

namespace App\Services\WireGuard;

use App\Models\Server;
use App\Services\WireGuard\Contracts\ServerDriverInterface;
use InvalidArgumentException;

class WireGuardManager
{
    public function forServer(Server $server): ServerDriverInterface
    {
        return match ($server->type) {
            'local' => new LocalDriver,
            'remote' => new SshDriver($server),
            default => throw new InvalidArgumentException("Unknown server type: {$server->type}"),
        };
    }
}
