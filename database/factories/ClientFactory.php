<?php

namespace Database\Factories;

use App\Enums\FirewallProfileEnum;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'server_id' => Server::factory(),
            'name' => fake()->words(2, true),
            'public_key' => base64_encode(fake()->sha256()),
            'private_key' => base64_encode(fake()->sha256()),
            'preshared_key' => base64_encode(fake()->sha256()),
            'ip_address' => fake()->localIpv4(),
            'dns' => '1.1.1.1',
            'firewall_profile' => FirewallProfileEnum::Isolated,
            'notes' => null,
            'is_active' => true,
            'last_handshake_at' => null,
        ];
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_handshake_at' => now()->subMinute(),
        ]);
    }

    public function management(): static
    {
        return $this->state(fn (array $attributes) => [
            'firewall_profile' => FirewallProfileEnum::Management,
        ]);
    }
}
