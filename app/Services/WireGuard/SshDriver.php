<?php

namespace App\Services\WireGuard;

use App\Models\Server;
use App\Services\WireGuard\Contracts\ServerDriverInterface;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SshDriver implements ServerDriverInterface
{
    private ?string $keyFile = null;

    public function __construct(private readonly Server $server) {}

    public function __destruct()
    {
        $this->cleanup();
    }

    public function run(string $command): array
    {
        $keyFile = $this->keyFile();

        $sshCommand = sprintf(
            'ssh -i %s -p %d -o StrictHostKeyChecking=no -o BatchMode=yes -o ConnectTimeout=10 %s@%s %s 2>&1',
            escapeshellarg($keyFile),
            $this->server->ssh_port ?? 22,
            escapeshellarg($this->server->ssh_user),
            escapeshellarg($this->server->host),
            escapeshellarg($command),
        );

        $output = [];
        $exitCode = 0;
        exec($sshCommand, $output, $exitCode);

        Log::info("Running wireguard {$command}");
        Log::info('Output', $output);
        Log::info("Exit Code: {$exitCode}");

        return [
            'output' => implode("\n", $output),
            'exit_code' => $exitCode,
        ];
    }

    /**
     * @return array<string, array{endpoint: string|null, bytes_received: int, bytes_sent: int, last_handshake: int}>
     */
    public function getPeerStats(string $interface): array
    {
        $result = $this->run("wg show {$interface} dump");

        dump($result);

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
        $path = "/etc/wireguard/{$interface}.conf";
        $result = $this->run('echo '.escapeshellarg($content)." | sudo tee {$path} > /dev/null && sudo chmod 600 {$path}");

        if ($result['exit_code'] !== 0) {
            throw new RuntimeException("Failed to write WireGuard config on [{$this->server->name}]: {$result['output']}");
        }
    }

    public function syncConfig(string $interface): void
    {
        $path = "/etc/wireguard/{$interface}.conf";
        $result = $this->run("sudo wg syncconf {$interface} <(sudo wg-quick strip {$path})");

        if ($result['exit_code'] !== 0) {
            $this->run("sudo wg-quick down {$interface} 2>/dev/null; sudo wg-quick up {$interface}");
        }
    }

    public function generatePrivateKey(): string
    {
        $result = $this->run('wg genkey');

        if ($result['exit_code'] !== 0 || blank($result['output'])) {
            throw new RuntimeException("Failed to generate WireGuard private key on [{$this->server->name}]. Is wireguard-tools installed?");
        }

        return trim($result['output']);
    }

    public function derivePublicKey(string $privateKey): string
    {
        $result = $this->run('echo '.escapeshellarg($privateKey).' | wg pubkey');

        if ($result['exit_code'] !== 0 || blank($result['output'])) {
            throw new RuntimeException("Failed to derive WireGuard public key on [{$this->server->name}].");
        }

        return trim($result['output']);
    }

    public function generatePresharedKey(): string
    {
        $result = $this->run('wg genpsk');

        if ($result['exit_code'] !== 0 || blank($result['output'])) {
            throw new RuntimeException("Failed to generate WireGuard pre-shared key on [{$this->server->name}].");
        }

        return trim($result['output']);
    }

    /**
     * Write the SSH private key to a secure temp file and return its path.
     */
    private function keyFile(): string
    {
        if ($this->keyFile !== null) {
            return $this->keyFile;
        }

        $path = tempnam(sys_get_temp_dir(), 'vpn_ssh_');

        if ($path === false) {
            throw new RuntimeException('Failed to create temporary file for SSH key.');
        }

        file_put_contents($path, $this->server->ssh_private_key."\n");
        chmod($path, 0600);

        $this->keyFile = $path;

        return $path;
    }

    private function cleanup(): void
    {
        if ($this->keyFile !== null && file_exists($this->keyFile)) {
            unlink($this->keyFile);
            $this->keyFile = null;
        }
    }
}
