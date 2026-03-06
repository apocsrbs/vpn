<?php

namespace App\Services\WireGuard;

use App\Enums\FirewallProfileEnum;
use App\Models\Client;
use App\Models\Server;
use App\Services\WireGuard\Contracts\ServerDriverInterface;

class FirewallManager
{
    public function __construct(private readonly ServerDriverInterface $driver) {}

    /**
     * Apply all firewall rules for a server (profile-based + custom rules).
     */
    public function applyForServer(Server $server): void
    {
        $server->load(['clients', 'firewallRules' => fn ($q) => $q->where('is_active', true)->orderBy('priority')]);

        $iface = $server->wg_interface;

        // Flush existing VPN-related FORWARD rules
        $this->driver->run("sudo iptables -F FORWARD 2>/dev/null || true");

        // Default FORWARD policy: accept (managed per-client)
        $this->driver->run('sudo iptables -P FORWARD ACCEPT');

        foreach ($server->clients->where('is_active', true) as $client) {
            $this->applyProfileRules($client, $iface);
        }

        // Apply custom server-wide rules (client_id = null)
        foreach ($server->firewallRules->whereNull('client_id') as $rule) {
            $this->applyRule($rule);
        }
    }

    private function applyProfileRules(Client $client, string $iface): void
    {
        $ip = $client->ip_address;
        $subnet = $client->server->subnet;

        match ($client->firewall_profile) {
            FirewallProfileEnum::Isolated => $this->applyIsolatedRules($ip, $subnet, $iface),
            FirewallProfileEnum::FullAccess => null, // No additional restrictions
            FirewallProfileEnum::Management => null, // No additional restrictions
        };

        // Apply client-specific custom rules
        foreach ($client->firewallRules->where('is_active', true)->sortBy('priority') as $rule) {
            $this->applyRule($rule);
        }
    }

    private function applyIsolatedRules(string $clientIp, string $subnet, string $iface): void
    {
        // Drop traffic from this client to other VPN clients
        $this->driver->run("sudo iptables -A FORWARD -i {$iface} -s {$clientIp} -d {$subnet} -j DROP");
        // Drop traffic to this client from other VPN clients
        $this->driver->run("sudo iptables -A FORWARD -i {$iface} -d {$clientIp} -s {$subnet} -j DROP");
    }

    private function applyRule(\App\Models\FirewallRule $rule): void
    {
        $parts = ['sudo iptables -A FORWARD'];

        if ($rule->source) {
            $parts[] = "-s {$rule->source}";
        }

        if ($rule->destination) {
            $parts[] = "-d {$rule->destination}";
        }

        if ($rule->protocol !== 'any') {
            $parts[] = "-p {$rule->protocol}";

            if ($rule->port) {
                $parts[] = "--dport {$rule->port}";
            }
        }

        $parts[] = '-j '.strtoupper($rule->action);

        $this->driver->run(implode(' ', $parts));
    }
}
