<?php

namespace App\Console\Commands;

use App\Models\Server;
use App\Services\WireGuard\ConfigGenerator;
use App\Services\WireGuard\FirewallManager;
use App\Services\WireGuard\WireGuardManager;
use Illuminate\Console\Command;

class SyncServer extends Command
{
    protected $signature = 'vpn:sync-server {server : Server ID or name}';

    protected $description = 'Sync WireGuard config and firewall rules to a server';

    public function handle(WireGuardManager $manager, ConfigGenerator $generator): int
    {
        $server = $this->resolveServer($this->argument('server'));

        if (! $server) {
            $this->error('Server not found.');

            return self::FAILURE;
        }

        $this->info("Syncing server: {$server->name}");

        $driver = $manager->forServer($server);

        $this->line('  Generating WireGuard config...');
        $config = $generator->generateServerConfig($server);

        $this->line('  Writing config file...');
        $driver->writeConfig($server->wg_interface, $config);

        $this->line('  Applying config (wg syncconf)...');
        $driver->syncConfig($server->wg_interface);

        $this->line('  Applying firewall rules...');
        (new FirewallManager($driver))->applyForServer($server);

        $this->info('Done.');

        return self::SUCCESS;
    }

    private function resolveServer(string $serverIdentifier): ?Server
    {
        return is_numeric($serverIdentifier)
            ? Server::find((int) $serverIdentifier)
            : Server::where('name', $serverIdentifier)->first();
    }
}
