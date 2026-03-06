<?php

namespace App\Services\WireGuard;

use App\Services\WireGuard\Contracts\ServerDriverInterface;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class LocalDriver implements ServerDriverInterface
{
    public function run(string $command): array
    {
        $output = [];
        $exitCode = 0;
        exec($command.' 2>&1', $output, $exitCode);

        Log::info("Running wireguard {$command}");
        Log::info('Output', $output);
        Log::info("Exit Code: {$exitCode}");

        return [
            'output' => implode("\n", $output),
            'exit_code' => $exitCode,
        ];
    }

    /**
     * @return array<string, array{endpoint: string, bytes_received: int, bytes_sent: int, last_handshake: int}>
     */
    public function getPeerStats(string $interface): array
    {
        $result = $this->run("sudo wg show {$interface} dump");

        if ($result['exit_code'] !== 0) {
            return [];
        }

        $peers = [];
        $lines = explode("\n", trim($result['output']));

        foreach ($lines as $index => $line) {
            if ($index === 0 || blank($line)) {
                // First line is the server itself (private key, public key, listen port, fwmark)
                continue;
            }

            $parts = explode("\t", $line);

            if (count($parts) < 8) {
                continue;
            }

            // Format: public_key, preshared_key, endpoint, allowed_ips, last_handshake, bytes_rx, bytes_tx, persistent_keepalive
            [$publicKey, , $endpoint, , $lastHandshake, $bytesReceived, $bytesSent] = $parts;

            $peers[$publicKey] = [
                'endpoint' => $endpoint === '(none)' ? null : $endpoint,
                'bytes_received' => (int) $bytesReceived,
                'bytes_sent' => (int) $bytesSent,
                'last_handshake' => (int) $lastHandshake,
            ];
        }

        return $peers;
    }

    public function writeConfig(string $interface, string $content): void
    {
        $path = "/etc/wireguard/{$interface}.conf";
        $result = $this->run("sudo echo ".escapeshellarg($content)." | sudo tee {$path} > /dev/null");

        if ($result['exit_code'] !== 0) {
            throw new RuntimeException("Failed to write WireGuard config: {$result['output']}");
        }

        $this->run("sudo chmod 600 {$path}");
    }

    public function syncConfig(string $interface): void
    {
        $path = "/etc/wireguard/{$interface}.conf";
        $result = $this->run("sudo wg syncconf {$interface} <(sudo wg-quick strip {$path})");

        if ($result['exit_code'] !== 0) {
            // Fallback: try restarting the interface
            $this->run("sudo wg-quick down {$interface} 2>/dev/null; sudo wg-quick up {$interface}");
        }
    }

    public function generatePrivateKey(): string
    {
        $result = $this->run('wg genkey');

        if ($result['exit_code'] !== 0 || blank($result['output'])) {
            throw new RuntimeException('Failed to generate WireGuard private key. Is wireguard-tools installed?');
        }

        return trim($result['output']);
    }

    public function derivePublicKey(string $privateKey): string
    {
        $result = $this->run('sudo echo '.escapeshellarg($privateKey).' | sudo wg pubkey');

        if ($result['exit_code'] !== 0 || blank($result['output'])) {
            throw new RuntimeException('Failed to derive WireGuard public key.');
        }

        return trim($result['output']);
    }

    public function generatePresharedKey(): string
    {
        $result = $this->run('sudo wg genpsk');

        if ($result['exit_code'] !== 0 || blank($result['output'])) {
            throw new RuntimeException('Failed to generate WireGuard pre-shared key.');
        }

        return trim($result['output']);
    }
}
