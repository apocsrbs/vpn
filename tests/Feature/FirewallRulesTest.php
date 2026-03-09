<?php

use App\Enums\FirewallProfileEnum;
use App\Models\Client;
use App\Models\FirewallRule;
use App\Models\Server;
use App\Models\User;
use App\Services\WireGuard\Contracts\ServerDriverInterface;
use App\Services\WireGuard\FirewallManager;
use Livewire\Livewire;

// Page access

test('firewall rules page requires authentication', function () {
    $this->get(route('firewall-rules.index'))->assertRedirect(route('login'));
});

test('firewall rules page is displayed', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('firewall-rules.index'))->assertOk();
});

// CRUD

test('firewall rules are listed', function () {
    $this->actingAs(User::factory()->create());

    FirewallRule::factory()->create(['name' => 'Block Peers']);

    Livewire::test('pages::firewall-rules.index')
        ->assertSee('Block Peers');
});

test('can create a firewall rule', function () {
    $this->actingAs(User::factory()->create());

    $server = Server::factory()->create();

    Livewire::test('pages::firewall-rules.index')
        ->call('openCreate')
        ->set('server_id', $server->id)
        ->set('name', 'Block DNS')
        ->set('direction', 'in')
        ->set('action', 'drop')
        ->set('protocol', 'udp')
        ->set('port', '53')
        ->set('priority', 50)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('firewall_rules', [
        'server_id' => $server->id,
        'name' => 'Block DNS',
        'direction' => 'in',
        'action' => 'drop',
        'protocol' => 'udp',
        'port' => '53',
        'priority' => 50,
    ]);
});

test('create rule validates required fields', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::firewall-rules.index')
        ->call('openCreate')
        ->call('save')
        ->assertHasErrors(['server_id', 'name']);
});

test('can edit a firewall rule', function () {
    $this->actingAs(User::factory()->create());

    $rule = FirewallRule::factory()->create(['name' => 'Old Name', 'priority' => 100]);

    Livewire::test('pages::firewall-rules.index')
        ->call('openEdit', $rule->id)
        ->assertSet('editingRuleId', $rule->id)
        ->assertSet('name', 'Old Name')
        ->set('name', 'New Name')
        ->set('priority', 200)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('firewall_rules', [
        'id' => $rule->id,
        'name' => 'New Name',
        'priority' => 200,
    ]);
});

test('can delete a firewall rule', function () {
    $this->actingAs(User::factory()->create());

    $rule = FirewallRule::factory()->create();

    Livewire::test('pages::firewall-rules.index')
        ->call('confirmDelete', $rule->id)
        ->assertSet('deletingRuleId', $rule->id)
        ->call('deleteRule')
        ->assertSet('deletingRuleId', null);

    $this->assertDatabaseMissing('firewall_rules', ['id' => $rule->id]);
});

test('filter by server shows only matching rules', function () {
    $this->actingAs(User::factory()->create());

    $server1 = Server::factory()->create();
    $server2 = Server::factory()->create();

    FirewallRule::factory()->create(['server_id' => $server1->id, 'name' => 'Rule for One']);
    FirewallRule::factory()->create(['server_id' => $server2->id, 'name' => 'Rule for Two']);

    Livewire::test('pages::firewall-rules.index')
        ->set('filterServer', $server1->id)
        ->assertSee('Rule for One')
        ->assertDontSee('Rule for Two');
});

// FirewallManager integration

test('applyForServer flushes and reapplies rules', function () {
    $commands = [];
    $driver = Mockery::mock(ServerDriverInterface::class);
    $driver->shouldReceive('run')->andReturnUsing(function (string $cmd) use (&$commands) {
        $commands[] = $cmd;

        return ['output' => '', 'exit_code' => 0];
    });

    $server = Server::factory()->create(['wg_interface' => 'wg0', 'subnet' => '10.8.0.0/24']);

    (new FirewallManager($driver))->applyForServer($server);

    expect($commands)->toContain('sudo iptables -F FORWARD 2>/dev/null || true');
    expect($commands)->toContain('sudo iptables -P FORWARD ACCEPT');
});

test('applyForServer applies isolation rules for isolated clients', function () {
    $commands = [];
    $driver = Mockery::mock(ServerDriverInterface::class);
    $driver->shouldReceive('run')->andReturnUsing(function (string $cmd) use (&$commands) {
        $commands[] = $cmd;

        return ['output' => '', 'exit_code' => 0];
    });

    $server = Server::factory()->create(['wg_interface' => 'wg0', 'subnet' => '10.8.0.0/24']);
    Client::factory()->create([
        'server_id' => $server->id,
        'ip_address' => '10.8.0.2',
        'firewall_profile' => FirewallProfileEnum::Isolated,
        'is_active' => true,
    ]);

    (new FirewallManager($driver))->applyForServer($server);

    expect($commands)->toContain('sudo iptables -A FORWARD -i wg0 -s 10.8.0.2 -d 10.8.0.0/24 -j DROP');
    expect($commands)->toContain('sudo iptables -A FORWARD -i wg0 -d 10.8.0.2 -s 10.8.0.0/24 -j DROP');
});

test('applyForServer applies custom firewall rules to correct chains', function () {
    $commands = [];
    $driver = Mockery::mock(ServerDriverInterface::class);
    $driver->shouldReceive('run')->andReturnUsing(function (string $cmd) use (&$commands) {
        $commands[] = $cmd;

        return ['output' => '', 'exit_code' => 0];
    });

    $server = Server::factory()->create(['wg_interface' => 'wg0', 'subnet' => '10.8.0.0/24']);
    FirewallRule::factory()->create([
        'server_id' => $server->id,
        'client_id' => null,
        'direction' => 'in',
        'action' => 'drop',
        'protocol' => 'tcp',
        'port' => '22',
        'source' => null,
        'destination' => null,
        'is_active' => true,
        'priority' => 100,
    ]);

    (new FirewallManager($driver))->applyForServer($server);

    expect($commands)->toContain('sudo iptables -A INPUT -p tcp --dport 22 -j DROP');
});
