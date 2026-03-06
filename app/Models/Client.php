<?php

namespace App\Models;

use App\Enums\FirewallProfileEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    /** @use HasFactory<\Database\Factories\ClientFactory> */
    use HasFactory;

    protected $fillable = [
        'server_id',
        'name',
        'public_key',
        'private_key',
        'preshared_key',
        'ip_address',
        'dns',
        'firewall_profile',
        'notes',
        'is_active',
        'last_handshake_at',
    ];

    protected function casts(): array
    {
        return [
            'private_key' => 'encrypted',
            'preshared_key' => 'encrypted',
            'firewall_profile' => FirewallProfileEnum::class,
            'is_active' => 'boolean',
            'last_handshake_at' => 'datetime',
        ];
    }

    public function isOnline(): bool
    {
        if (! $this->last_handshake_at) {
            return false;
        }

        return $this->last_handshake_at->isAfter(now()->subMinutes(3));
    }

    public function latestStat(): ?ClientStat
    {
        return $this->clientStats()->latest('recorded_at')->first();
    }

    /** @return BelongsTo<Server, $this> */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /** @return HasMany<ClientStat, $this> */
    public function clientStats(): HasMany
    {
        return $this->hasMany(ClientStat::class);
    }

    /** @return HasMany<FirewallRule, $this> */
    public function firewallRules(): HasMany
    {
        return $this->hasMany(FirewallRule::class);
    }
}
