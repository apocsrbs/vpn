<?php

namespace App\Console\Commands;

use App\Jobs\CollectServerStats;
use App\Models\Server;
use Illuminate\Console\Command;

class CollectStats extends Command
{
    protected $signature = 'vpn:collect-stats {server? : Optional server ID or name}';

    protected $description = 'Collect WireGuard stats from all active servers (or a specific server)';

    public function handle(): int
    {
        $query = Server::query()->where('is_active', true);

        $serverIdentifier = $this->argument('server');
        if ($serverIdentifier) {
            $query->where(
                is_numeric($serverIdentifier) ? 'id' : 'name',
                $serverIdentifier
            );
        }

        $servers = $query->get();

        if ($servers->isEmpty()) {
            $this->warn('No active servers found.');

            return self::SUCCESS;
        }

        foreach ($servers as $server) {
            $this->line("Dispatching stats collection for: {$server->name}");
            CollectServerStats::dispatchSync($server);
        }

        $this->info('Stats collected.');

        return self::SUCCESS;
    }
}
