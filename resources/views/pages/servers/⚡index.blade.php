<?php

use App\Models\Server;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Servers')] class extends Component {
    public ?int $deletingServerId = null;

    public function deleteServer(): void
    {
        $server = Server::findOrFail($this->deletingServerId);
        $server->delete();
        $this->deletingServerId = null;
    }

    public function getServersProperty()
    {
        return Server::query()->withCount('clients')->orderBy('name')->get();
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Servers</flux:heading>
            <flux:button href="{{ route('servers.create') }}" variant="primary" icon="plus" wire:navigate>
                Add Server
            </flux:button>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Type</flux:table.column>
                <flux:table.column>Endpoint</flux:table.column>
                <flux:table.column>Subnet</flux:table.column>
                <flux:table.column>Clients</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse($this->servers as $server)
                    <flux:table.row wire:key="{{ $server->id }}">
                        <flux:table.cell>
                            <a href="{{ route('servers.show', $server) }}" wire:navigate class="font-medium hover:underline">
                                {{ $server->name }}
                            </a>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge color="{{ $server->type === 'local' ? 'blue' : 'purple' }}" size="sm">
                                {{ ucfirst($server->type) }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="text-zinc-500">{{ $server->endpoint }}</flux:table.cell>
                        <flux:table.cell class="text-zinc-500 font-mono text-sm">{{ $server->subnet }}</flux:table.cell>
                        <flux:table.cell>{{ $server->clients_count }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-2">
                                <div class="size-2 rounded-full {{ $server->is_active ? 'bg-green-500' : 'bg-zinc-400' }}"></div>
                                <flux:text class="text-sm">{{ $server->is_active ? 'Active' : 'Inactive' }}</flux:text>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-2">
                                <flux:button href="{{ route('servers.show', $server) }}" size="sm" variant="ghost" wire:navigate>
                                    View
                                </flux:button>
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    class="text-red-500 hover:text-red-600"
                                    wire:click="$set('deletingServerId', {{ $server->id }})"
                                >
                                    Delete
                                </flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="py-12 text-center text-zinc-400">
                            No servers configured yet. <a href="{{ route('servers.create') }}" wire:navigate class="text-indigo-500 hover:underline">Add your first server.</a>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        {{-- Delete confirmation modal --}}
        <flux:modal name="confirm-delete-server" :show="$deletingServerId !== null" @close="$wire.set('deletingServerId', null)">
            <div class="space-y-4 p-6">
                <flux:heading size="lg">Delete Server</flux:heading>
                <flux:text>Are you sure you want to delete this server? All clients and their statistics will also be deleted. This action cannot be undone.</flux:text>
                <div class="flex gap-3 justify-end">
                    <flux:button wire:click="$set('deletingServerId', null)" variant="ghost">Cancel</flux:button>
                    <flux:button wire:click="deleteServer" variant="danger">Delete</flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
</div>
