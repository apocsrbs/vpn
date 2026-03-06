<?php

namespace Database\Factories;

use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FirewallRule>
 */
class FirewallRuleFactory extends Factory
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
            'client_id' => null,
            'name' => fake()->words(3, true),
            'direction' => fake()->randomElement(['in', 'out', 'forward']),
            'action' => fake()->randomElement(['accept', 'drop']),
            'protocol' => 'any',
            'source' => null,
            'destination' => null,
            'port' => null,
            'priority' => 100,
            'is_active' => true,
        ];
    }
}
