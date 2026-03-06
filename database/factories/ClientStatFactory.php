<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ClientStat>
 */
class ClientStatFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $client = Client::factory()->create();

        return [
            'client_id' => $client->id,
            'server_id' => $client->server_id,
            'bytes_sent' => fake()->numberBetween(0, 100_000_000),
            'bytes_received' => fake()->numberBetween(0, 500_000_000),
            'last_handshake_at' => fake()->optional()->dateTimeThisMonth(),
            'remote_endpoint' => fake()->optional()->localIpv4().':'.fake()->numberBetween(1024, 65535),
            'is_online' => false,
            'recorded_at' => now(),
            'created_at' => now(),
        ];
    }
}
