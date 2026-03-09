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
        $server->load([
            'clients' => fn ($q) => $q->where('is_active', true)->with([
                'firewallRules' => fn ($q) => $q->where('is_active', true)->orderBy('priority'),
            ]),
            'firewallRules' => fn ($q) => $q->whereNull('client_id')->where('is_active', true)->orderBy('priority'),
        ]);

        $iface = $server->wg_interface;
        $subnet = $server->subnet;

        // Flush existing managed rules
        $this->driver->run('sudo iptables -F FORWARD 2>/dev/null || true');

        // Default FORWARD policy: accept (managed per-client)
        $this->driver->run('sudo iptables -P FORWARD ACCEPT');

        foreach ($server->clients as $client) {
            $this->applyProfileRules($client, $iface, $subnet);
        }

        // Apply custom server-wide rules (client_id = null)
        foreach ($server->firewallRules as $rule) {
            $this->applyRule($rule);
        }
    }

    private function applyProfileRules(Client $client, string $iface, string $subnet): void
    {
        $ip = $client->ip_address;

        match ($client->firewall_profile) {
            FirewallProfileEnum::Isolated => $this->applyIsolatedRules($ip, $subnet, $iface),
            FirewallProfileEnum::FullAccess => null, // No additional restrictions
            FirewallProfileEnum::Management => null, // No additional restrictions
        };

        // Apply client-specific custom rules (already eager loaded)
        foreach ($client->firewallRules as $rule) {
            $this->applyRule($rule);
        }
    }

    private function applyIsolatedRules(string $clientIp, string $subnet, string $iface): void
    {
        // Block forwarding completely
        $this->driver->run("sudo iptables -A FORWARD -s {$clientIp} -j DROP");
        $this->driver->run("sudo iptables -A FORWARD -d {$clientIp} -j DROP");

        // Block traffic entering via VPN interface
        $this->driver->run("sudo iptables -A INPUT -i {$iface} -s {$clientIp} -j DROP");
        $this->driver->run("sudo iptables -A OUTPUT -o {$iface} -d {$clientIp} -j DROP");
    }

    private function applyRule(\App\Models\FirewallRule $rule): void
    {
        $chain = match ($rule->direction) {
            'in' => 'INPUT',
            'out' => 'OUTPUT',
            default => 'FORWARD',
        };

        $parts = ["sudo iptables -A {$chain}"];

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
