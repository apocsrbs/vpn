<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientStat extends Model
{
    /** @use HasFactory<\Database\Factories\ClientStatFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'client_id',
        'server_id',
        'bytes_sent',
        'bytes_received',
        'last_handshake_at',
        'remote_endpoint',
        'is_online',
        'recorded_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'bytes_sent' => 'integer',
            'bytes_received' => 'integer',
            'is_online' => 'boolean',
            'last_handshake_at' => 'datetime',
            'recorded_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<Server, $this> */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
