<?php

use App\Models\Client;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Clients')] class extends Component {
    public ?int $deletingClientId = null;
    public string $search = '';

    public function deleteClient(): void
    {
        Client::findOrFail($this->deletingClientId)->delete();
        $this->deletingClientId = null;
    }

    public function getClientsProperty()
    {
        return Client::query()
            ->with(['server', 'clientStats' => fn ($q) => $q->latest('recorded_at')->limit(1)])
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->get();
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6" wire:poll.60s>
        <div class="flex items-center justify-between gap-4">
            <flux:heading size="xl">Clients</flux:heading>
            <div class="flex items-center gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Search clients…" icon="magnifying-glass" size="sm" />
                <flux:button href="{{ route('clients.create') }}" variant="primary" icon="plus" wire:navigate>
                    Add Client
                </flux:button>
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Server</flux:table.column>
                <flux:table.column>IP Address</flux:table.column>
                <flux:table.column>Profile</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column>Bandwidth</flux:table.column>
                <flux:table.column>Last Seen</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse($this->clients as $client)
                    @php $stat = $client->clientStats->first(); @endphp
                    <flux:table.row wire:key="{{ $client->id }}">
                        <flux:table.cell>
                            <a href="{{ route('clients.show', $client) }}" wire:navigate class="font-medium hover:underline">
                                {{ $client->name }}
                            </a>
                        </flux:table.cell>
                        <flux:table.cell class="text-zinc-500 text-sm">{{ $client->server->name }}</flux:table.cell>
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
                        <flux:table.cell class="text-sm text-zinc-500">
                            @if($stat)
                                ↑ {{ number_format($stat->bytes_sent / 1024 / 1024, 1) }} MB
                                ↓ {{ number_format($stat->bytes_received / 1024 / 1024, 1) }} MB
                            @else
                                —
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="text-sm text-zinc-500">
                            {{ $client->last_handshake_at?->diffForHumans() ?? 'Never' }}
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-2">
                                <flux:button href="{{ route('clients.show', $client) }}" size="sm" variant="ghost" wire:navigate>
                                    View
                                </flux:button>
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    class="text-red-500 hover:text-red-600"
                                    wire:click="$set('deletingClientId', {{ $client->id }})"
                                >
                                    Delete
                                </flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="8" class="py-12 text-center text-zinc-400">
                            No clients found. <a href="{{ route('clients.create') }}" wire:navigate class="text-brand-600 hover:text-brand-500 dark:text-brand-400 dark:hover:text-brand-300 font-medium hover:underline">Add your first client.</a>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        <flux:modal name="confirm-delete-client" :show="$deletingClientId !== null" @close="$wire.set('deletingClientId', null)">
            <div class="space-y-4 p-6">
                <flux:heading size="lg">Delete Client</flux:heading>
                <flux:text>Are you sure you want to delete this client? Their profile and all statistics will be permanently removed.</flux:text>
                <div class="flex gap-3 justify-end">
                    <flux:button wire:click="$set('deletingClientId', null)" variant="ghost">Cancel</flux:button>
                    <flux:button wire:click="deleteClient" variant="danger">Delete</flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
</div>
