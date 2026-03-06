<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Server>
 */
class ServerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'type' => 'local',
            'host' => null,
            'ssh_port' => 22,
            'ssh_user' => null,
            'ssh_private_key' => null,
            'wg_interface' => 'wg0',
            'listen_port' => 51820,
            'public_key' => base64_encode(fake()->sha256()),
            'private_key' => base64_encode(fake()->sha256()),
            'subnet' => '10.8.0.0/24',
            'endpoint' => fake()->ipv4().':51820',
            'dns' => '1.1.1.1',
            'is_active' => true,
        ];
    }

    public function remote(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'remote',
            'host' => fake()->ipv4(),
            'ssh_user' => 'root',
            'ssh_private_key' => '-----BEGIN OPENSSH PRIVATE KEY-----',
        ]);
    }
}
