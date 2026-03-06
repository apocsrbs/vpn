<?php

namespace App\Services\WireGuard;

use App\Services\WireGuard\Contracts\ServerDriverInterface;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class LocalDriver implements ServerDriverInterface
{
    public function run(string $command): array
    {
        Log::info("Running wireguard: {$command}");

        $output = [];
        $exitCode = 0;

        exec($command.' 2>&1', $output, $exitCode);

        Log::info('Wireguard output', ['lines' => $output]);
        Log::info("Wireguard exit code: {$exitCode}");

        return [
            'output' => implode("\n", $output),
            'exit_code' => $exitCode,
        ];
    }

    protected function assertValidInterface(string $interface): void
    {
        if (! preg_match('/^[a-zA-Z0-9_=+.-]{1,15}$/', $interface)) {
            throw new RuntimeException("Invalid WireGuard interface name: {$interface}");
        }
    }

    protected function getConfigPath(string $interface): string
    {
        $this->assertValidInterface($interface);

        return "/etc/wireguard/{$interface}.conf";
    }

    /**
     * @return array<string, array{endpoint: ?string, bytes_received: int, bytes_sent: int, last_handshake: int}>
     */
    public function getPeerStats(string $interface): array
    {
        $this->assertValidInterface($interface);

        $result = $this->run('sudo wg show '.escapeshellarg($interface).' dump');

        if ($result['exit_code'] !== 0) {
            return [];
        }

        $peers = [];
        $lines = explode("\n", trim($result['output']));

        foreach ($lines as $index => $line) {
            if ($index === 0 || blank($line)) {
                continue;
            }

            $parts = explode("\t", $line);

            if (count($parts) < 8) {
                continue;
            }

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
        $path = $this->getConfigPath($interface);
        $tmpPath = storage_path("app/wireguard/{$interface}.conf");

        $dir = dirname($tmpPath);
        if (! is_dir($dir) && ! mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new RuntimeException("Failed to create temp directory: {$dir}");
        }

        if (file_put_contents($tmpPath, $content) === false) {
            throw new RuntimeException("Failed to write temp WireGuard config: {$tmpPath}");
        }

        chmod($tmpPath, 0600);

        $result = $this->run(
            'sudo install -m 600 -o root -g root '.
            escapeshellarg($tmpPath).' '.
            escapeshellarg($path)
        );

        @unlink($tmpPath);

        if ($result['exit_code'] !== 0) {
            throw new RuntimeException("Failed to write WireGuard config: {$result['output']}");
        }
    }

    public function syncConfig(string $interface): void
    {
        $path = $this->getConfigPath($interface);
        $tmp = storage_path("app/wireguard/{$interface}.strip.conf");

        $strip = $this->run('sudo wg-quick strip ' . escapeshellarg($path));

        if ($strip['exit_code'] === 0) {
            file_put_contents($tmp, $strip['output']);
            chmod($tmp, 0600);

            $sync = $this->run(
                'sudo wg syncconf ' . escapeshellarg($interface) . ' ' . escapeshellarg($tmp)
            );

            @unlink($tmp);

            if ($sync['exit_code'] === 0) {
                return;
            }
        }

        @unlink($tmp);

        $this->run('sudo wg-quick down ' . escapeshellarg($interface));
        $up = $this->run('sudo wg-quick up ' . escapeshellarg($interface));

        if ($up['exit_code'] !== 0) {
            throw new RuntimeException("Failed to sync WireGuard config: {$up['output']}");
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
        $command = 'bash -lc '.escapeshellarg(
            'printf %s '.escapeshellarg($privateKey).' | wg pubkey'
        );

        $result = $this->run($command);

        if ($result['exit_code'] !== 0 || blank($result['output'])) {
            throw new RuntimeException('Failed to derive WireGuard public key.');
        }

        return trim($result['output']);
    }

    public function generatePresharedKey(): string
    {
        $result = $this->run('wg genpsk');

        if ($result['exit_code'] !== 0 || blank($result['output'])) {
            throw new RuntimeException('Failed to generate WireGuard pre-shared key.');
        }

        return trim($result['output']);
    }
}
