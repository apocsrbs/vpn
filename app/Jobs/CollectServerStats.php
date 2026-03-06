<?php

namespace App\Jobs;

use App\Models\Client;
use App\Models\ClientStat;
use App\Models\Server;
use App\Services\WireGuard\WireGuardManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class CollectServerStats implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Server $server) {}

    public function handle(WireGuardManager $manager): void
    {
        try {
            $driver = $manager->forServer($this->server);
            $peerStats = $driver->getPeerStats($this->server->wg_interface);
            dump($peerStats);
        } catch (Throwable) {
            return;
        }

        $now = now();
        $clients = $this->server->clients()->where('is_active', true)->get()->keyBy('public_key');

        foreach ($peerStats as $publicKey => $stats) {
            /** @var Client|null $client */
            $client = $clients->get($publicKey);

            if (! $client) {
                continue;
            }

            $lastHandshake = $stats['last_handshake'] > 0
                ? \Carbon\Carbon::createFromTimestamp($stats['last_handshake'])
                : null;

            $isOnline = $lastHandshake !== null && $lastHandshake->isAfter($now->copy()->subMinutes(3));

            ClientStat::create([
                'client_id' => $client->id,
                'server_id' => $this->server->id,
                'bytes_sent' => $stats['bytes_sent'],
                'bytes_received' => $stats['bytes_received'],
                'last_handshake_at' => $lastHandshake,
                'remote_endpoint' => $stats['endpoint'],
                'is_online' => $isOnline,
                'recorded_at' => $now,
                'created_at' => $now,
            ]);

            $client->update(['last_handshake_at' => $lastHandshake]);
        }

        // Mark any clients not in the stats response as offline (no handshake seen)
        $seenPublicKeys = array_keys($peerStats);
        $clients->whereNotIn('public_key', $seenPublicKeys)->each(function (Client $client) use ($now): void {
            ClientStat::create([
                'client_id' => $client->id,
                'server_id' => $this->server->id,
                'bytes_sent' => 0,
                'bytes_received' => 0,
                'last_handshake_at' => null,
                'remote_endpoint' => null,
                'is_online' => false,
                'recorded_at' => $now,
                'created_at' => $now,
            ]);
        });
    }
}
