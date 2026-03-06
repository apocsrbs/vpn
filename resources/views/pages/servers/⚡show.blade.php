<?php

use App\Models\Server;
use App\Services\WireGuard\ConfigGenerator;
use App\Services\WireGuard\FirewallManager;
use App\Services\WireGuard\WireGuardManager;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Server')] class extends Component {
    public Server $server;

    public bool $syncSuccess = false;
    public bool $syncError = false;
    public string $syncMessage = '';

    public function syncServer(WireGuardManager $manager, ConfigGenerator $generator): void
    {
        try {
            $driver = $manager->forServer($this->server);
            $config = $generator->generateServerConfig($this->server);
            $driver->writeConfig($this->server->wg_interface, $config);
            $driver->syncConfig($this->server->wg_interface);
            (new FirewallManager($driver))->applyForServer($this->server);

            $this->syncSuccess = true;
            $this->syncMessage = 'Server configuration synced successfully.';
        } catch (\Throwable $e) {
            $this->syncError = true;
            $this->syncMessage = $e->getMessage();
        }
    }

    public function getClientsProperty()
    {
        return $this->server->clients()->with('server')->orderBy('name')->get();
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button href="{{ route('servers.index') }}" variant="ghost" icon="arrow-left" wire:navigate />
                <div>
                    <flux:heading size="xl">{{ $server->name }}</flux:heading>
                    <flux:text class="text-zinc-500">{{ $server->endpoint }}</flux:text>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <flux:button wire:click="syncServer" wire:loading.attr="disabled" variant="primary" icon="arrow-path">
                    <span wire:loading.remove>Sync Config</span>
                    <span wire:loading>Syncing…</span>
                </flux:button>
            </div>
        </div>

        @if($syncSuccess)
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.heading>Success</flux:callout.heading>
                <flux:callout.text>{{ $syncMessage }}</flux:callout.text>
            </flux:callout>
        @endif

        @if($syncError)
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.heading>Sync Failed</flux:callout.heading>
                <flux:callout.text>{{ $syncMessage }}</flux:callout.text>
            </flux:callout>
        @endif

        <div class="grid gap-4 lg:grid-cols-3">
            <flux:card>
                <div class="p-4 space-y-3">
                    <flux:heading size="sm">Configuration</flux:heading>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <flux:text class="text-zinc-500">Type</flux:text>
                            <flux:badge color="{{ $server->type === 'local' ? 'blue' : 'purple' }}" size="sm">{{ ucfirst($server->type) }}</flux:badge>
                        </div>
                        <div class="flex justify-between">
                            <flux:text class="text-zinc-500">Interface</flux:text>
                            <flux:text class="font-mono">{{ $server->wg_interface }}</flux:text>
                        </div>
                        <div class="flex justify-between">
                            <flux:text class="text-zinc-500">Listen Port</flux:text>
                            <flux:text class="font-mono">{{ $server->listen_port }}</flux:text>
                        </div>
                        <div class="flex justify-between">
                            <flux:text class="text-zinc-500">Subnet</flux:text>
                            <flux:text class="font-mono">{{ $server->subnet }}</flux:text>
                        </div>
                        <div class="flex justify-between">
                            <flux:text class="text-zinc-500">DNS</flux:text>
                            <flux:text class="font-mono">{{ $server->dns }}</flux:text>
                        </div>
                    </div>
                </div>
            </flux:card>

            <flux:card class="lg:col-span-2">
                <div class="p-4 space-y-2">
                    <flux:heading size="sm">Public Key</flux:heading>
                    <div class="flex items-center gap-2">
                        <flux:text class="font-mono text-xs break-all text-zinc-600 dark:text-zinc-400">{{ $server->public_key }}</flux:text>
                    </div>
                </div>
            </flux:card>
        </div>

        {{-- Clients --}}
        <div>
            <div class="mb-4 flex items-center justify-between">
                <flux:heading size="lg">Clients ({{ $this->clients->count() }})</flux:heading>
                <flux:button href="{{ route('clients.create') }}" size="sm" variant="ghost" icon="plus" wire:navigate>
                    Add Client
                </flux:button>
            </div>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Name</flux:table.column>
                    <flux:table.column>IP Address</flux:table.column>
                    <flux:table.column>Profile</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Last Seen</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($this->clients as $client)
                        <flux:table.row wire:key="{{ $client->id }}">
                            <flux:table.cell class="font-medium">{{ $client->name }}</flux:table.cell>
                            <flux:table.cell class="font-mono text-sm">{{ $client->ip_address }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge color="{{ $client->firewall_profile->color() }}" size="sm">
                                    {{ $client->firewall_profile->label() }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-2">
                                    <div class="size-2 rounded-full {{ $client->isOnline() ? 'bg-green-500' : 'bg-zinc-400' }}"></div>
                                    <flux:text class="text-sm">{{ $client->isOnline() ? 'Online' : 'Offline' }}</flux:text>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="text-zinc-500 text-sm">
                                {{ $client->last_handshake_at?->diffForHumans() ?? 'Never' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:button href="{{ route('clients.show', $client) }}" size="sm" variant="ghost" wire:navigate>
                                    View
                                </flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-8 text-center text-zinc-400">
                                No clients on this server yet.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </div>
</div>
