<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Server extends Model
{
    /** @use HasFactory<\Database\Factories\ServerFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'host',
        'ssh_port',
        'ssh_user',
        'ssh_private_key',
        'wg_interface',
        'listen_port',
        'public_key',
        'private_key',
        'subnet',
        'endpoint',
        'dns',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'ssh_private_key' => 'encrypted',
            'private_key' => 'encrypted',
            'is_active' => 'boolean',
            'listen_port' => 'integer',
            'ssh_port' => 'integer',
        ];
    }

    public function isLocal(): bool
    {
        return $this->type === 'local';
    }

    public function isRemote(): bool
    {
        return $this->type === 'remote';
    }

    /**
     * Return the next available IP in the server's subnet for a new client.
     */
    public function nextAvailableIp(): ?string
    {
        [$network, $prefix] = explode('/', $this->subnet);
        $networkLong = ip2long($network);
        $usedIps = $this->clients()->pluck('ip_address')->map(fn ($ip) => ip2long($ip))->toArray();

        // Skip .0 (network) and .1 (gateway/server), start from .2
        for ($i = 2; $i < (2 ** (32 - (int) $prefix)); $i++) {
            $candidate = $networkLong + $i;
            if (! in_array($candidate, $usedIps)) {
                return long2ip($candidate);
            }
        }

        return null;
    }

    /** @return HasMany<Client, $this> */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    /** @return HasMany<FirewallRule, $this> */
    public function firewallRules(): HasMany
    {
        return $this->hasMany(FirewallRule::class);
    }

    /** @return HasMany<ClientStat, $this> */
    public function clientStats(): HasMany
    {
        return $this->hasMany(ClientStat::class);
    }
}
