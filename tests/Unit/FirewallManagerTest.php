<?php

use App\Models\FirewallRule;
use App\Services\WireGuard\Contracts\ServerDriverInterface;
use App\Services\WireGuard\FirewallManager;

function makeDriver(array &$commands = []): ServerDriverInterface
{
    $driver = Mockery::mock(ServerDriverInterface::class);
    $driver->shouldReceive('run')->andReturnUsing(function (string $cmd) use (&$commands) {
        $commands[] = $cmd;

        return ['output' => '', 'exit_code' => 0];
    });

    return $driver;
}

test('applyRule uses INPUT chain for direction in', function () {
    $commands = [];
    $rule = new FirewallRule([
        'direction' => 'in',
        'action' => 'drop',
        'protocol' => 'any',
        'source' => null,
        'destination' => null,
        'port' => null,
    ]);

    $manager = new FirewallManager(makeDriver($commands));
    (new ReflectionMethod($manager, 'applyRule'))->invoke($manager, $rule);

    expect($commands)->toContain('sudo iptables -A INPUT -j DROP');
});

test('applyRule uses OUTPUT chain for direction out', function () {
    $commands = [];
    $rule = new FirewallRule([
        'direction' => 'out',
        'action' => 'accept',
        'protocol' => 'any',
        'source' => null,
        'destination' => null,
        'port' => null,
    ]);

    $manager = new FirewallManager(makeDriver($commands));
    (new ReflectionMethod($manager, 'applyRule'))->invoke($manager, $rule);

    expect($commands)->toContain('sudo iptables -A OUTPUT -j ACCEPT');
});

test('applyRule uses FORWARD chain for direction forward', function () {
    $commands = [];
    $rule = new FirewallRule([
        'direction' => 'forward',
        'action' => 'drop',
        'protocol' => 'any',
        'source' => null,
        'destination' => null,
        'port' => null,
    ]);

    $manager = new FirewallManager(makeDriver($commands));
    (new ReflectionMethod($manager, 'applyRule'))->invoke($manager, $rule);

    expect($commands)->toContain('sudo iptables -A FORWARD -j DROP');
});

test('applyRule includes source, destination, protocol and port', function () {
    $commands = [];
    $rule = new FirewallRule([
        'direction' => 'forward',
        'action' => 'drop',
        'protocol' => 'tcp',
        'source' => '10.8.0.2',
        'destination' => '10.8.0.3',
        'port' => '443',
    ]);

    $manager = new FirewallManager(makeDriver($commands));
    (new ReflectionMethod($manager, 'applyRule'))->invoke($manager, $rule);

    expect($commands)->toContain('sudo iptables -A FORWARD -s 10.8.0.2 -d 10.8.0.3 -p tcp --dport 443 -j DROP');
});
