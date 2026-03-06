<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\WireGuard\ConfigGenerator;
use Illuminate\Console\Command;

class SetupClient extends Command
{
    protected $signature = 'vpn:setup-client {client : Client ID or name}';

    protected $description = 'Display setup instructions and profile for a VPN client';

    public function handle(ConfigGenerator $generator): int
    {
        $client = $this->resolveClient($this->argument('client'));

        if (! $client) {
            $this->error('Client not found.');

            return self::FAILURE;
        }

        $client->load('server');

        $this->info("=== Setup instructions for: {$client->name} ===");
        $this->newLine();

        $this->line('<fg=yellow>Step 1:</> Install WireGuard on the client machine:');
        $this->line('  Linux:   sudo apt install wireguard');
        $this->line('  macOS:   brew install wireguard-tools  OR install WireGuard from App Store');
        $this->line('  Windows: https://www.wireguard.com/install/');
        $this->newLine();

        $this->line('<fg=yellow>Step 2:</> Save the following config as <fg=green>/etc/wireguard/wg0.conf</>:');
        $this->newLine();
        $this->line($generator->generateClientConfig($client));
        $this->newLine();

        $this->line('<fg=yellow>Step 3:</> Enable and start WireGuard:');
        $this->line('  Linux:   sudo wg-quick up wg0');
        $this->line('           sudo systemctl enable wg-quick@wg0  (for auto-start)');
        $this->line('  macOS:   wg-quick up wg0');
        $this->line('  Windows: Import the config file in the WireGuard app');
        $this->newLine();

        $profileUrl = route('clients.profile', $client);
        $this->line("<fg=yellow>Download profile:</> {$profileUrl}");
        $this->newLine();

        return self::SUCCESS;
    }

    private function resolveClient(string $identifier): ?Client
    {
        return is_numeric($identifier)
            ? Client::find((int) $identifier)
            : Client::where('name', $identifier)->first();
    }
}
