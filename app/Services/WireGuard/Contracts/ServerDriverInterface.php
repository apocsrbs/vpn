<?php

namespace App\Services\WireGuard\Contracts;

interface ServerDriverInterface
{
    /**
     * Run a command on the server.
     *
     * @return array{output: string, exit_code: int}
     */
    public function run(string $command): array;

    /**
     * Get WireGuard peer stats via `wg show {iface} dump`.
     *
     * @return array<string, array{endpoint: string, bytes_received: int, bytes_sent: int, last_handshake: int}>
     */
    public function getPeerStats(string $interface): array;

    /**
     * Write the given config content to the WireGuard config file.
     */
    public function writeConfig(string $interface, string $content): void;

    /**
     * Reload WireGuard config non-disruptively using `wg syncconf`.
     */
    public function syncConfig(string $interface): void;

    /**
     * Generate a WireGuard private key.
     */
    public function generatePrivateKey(): string;

    /**
     * Derive a public key from a private key.
     */
    public function derivePublicKey(string $privateKey): string;

    /**
     * Generate a pre-shared key.
     */
    public function generatePresharedKey(): string;
}
