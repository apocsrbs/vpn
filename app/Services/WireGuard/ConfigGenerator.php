<?php

namespace App\Services\WireGuard;

use App\Models\Client;
use App\Models\Server;

class ConfigGenerator
{
    /**
     * Generate the server-side WireGuard config file content.
     */
    public function generateServerConfig(Server $server): string
    {
        $server->load('clients');

        $subnetParts = explode('/', $server->subnet);
        $ipParts = explode('.', $subnetParts[0]);

        $lines = [
            '[Interface]',
            "PrivateKey = {$server->private_key}",
            'Address = '.$ipParts[0].'.'.$ipParts[1].'.'.$ipParts[2].'.1'.'/'.$subnetParts[1],
            "ListenPort = {$server->listen_port}",
            '',
            '# Post-up/down iptables rules for NAT and forwarding',
            "PostUp = iptables -A FORWARD -i {$server->wg_interface} -j ACCEPT; iptables -t nat -A POSTROUTING -o eth0 -j MASQUERADE",
            "PostDown = iptables -D FORWARD -i {$server->wg_interface} -j ACCEPT; iptables -t nat -D POSTROUTING -o eth0 -j MASQUERADE",
            '',
        ];

        foreach ($server->clients->where('is_active', true) as $client) {
            $lines[] = "# {$client->name}";
            $lines[] = '[Peer]';
            $lines[] = "PublicKey = {$client->public_key}";
            $lines[] = "PresharedKey = {$client->preshared_key}";
            $lines[] = "AllowedIPs = {$client->ip_address}/32";
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    /**
     * Generate the client-side WireGuard config file content (.conf file).
     */
    public function generateClientConfig(Client $client): string
    {
        $client->load('server');
        $server = $client->server;

        $dns = $client->dns ?? $server->dns;
        $allowedIps = $this->resolveAllowedIps($client);

        $lines = [
            '[Interface]',
            "PrivateKey = {$client->private_key}",
            "Address = {$client->ip_address}/32",
            "DNS = {$dns}",
            '',
            '[Peer]',
            "PublicKey = {$server->public_key}",
            "PresharedKey = {$client->preshared_key}",
            "Endpoint = {$server->endpoint}",
            "AllowedIPs = {$allowedIps}",
            'PersistentKeepalive = 25',
        ];

        return implode("\n", $lines);
    }

    private function resolveAllowedIps(Client $client): string
    {
        return match ($client->firewall_profile) {
            \App\Enums\FirewallProfileEnum::Isolated => '0.0.0.0/0, ::/0',
            \App\Enums\FirewallProfileEnum::FullAccess => '0.0.0.0/0, ::/0',
            \App\Enums\FirewallProfileEnum::Management => '0.0.0.0/0, ::/0',
        };
    }
}
