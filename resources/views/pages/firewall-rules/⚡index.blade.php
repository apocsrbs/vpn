<?php

use App\Models\Client;
use App\Models\FirewallRule;
use App\Models\Server;
use App\Services\WireGuard\FirewallManager;
use App\Services\WireGuard\WireGuardManager;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Firewall Rules')] class extends Component {
    public ?int $editingRuleId = null;
    public ?int $deletingRuleId = null;

    public bool $syncSuccess = false;
    public bool $syncError = false;
    public string $syncMessage = '';

    // Form fields
    public ?int $server_id = null;
    public ?int $client_id = null;
    public string $name = '';
    public string $direction = 'forward';
    public string $action = 'drop';
    public string $protocol = 'any';
    public string $source = '';
    public string $destination = '';
    public string $port = '';
    public int $priority = 100;
    public bool $is_active = true;

    public string $filterServer = '';

    public function openCreate(): void
    {
        $this->resetForm();
        $this->editingRuleId = null;
        $this->modal('rule-form')->show();
    }

    public function openEdit(FirewallRule $rule): void
    {
        $this->resetForm();
        $this->editingRuleId = $rule->id;
        $this->server_id = $rule->server_id;
        $this->client_id = $rule->client_id;
        $this->name = $rule->name;
        $this->direction = $rule->direction;
        $this->action = $rule->action;
        $this->protocol = $rule->protocol;
        $this->source = $rule->source ?? '';
        $this->destination = $rule->destination ?? '';
        $this->port = $rule->port ?? '';
        $this->priority = $rule->priority;
        $this->is_active = $rule->is_active;
        $this->modal('rule-form')->show();
    }

    public function save(): void
    {
        $this->validate([
            'server_id' => ['required', 'exists:servers,id'],
            'name' => ['required', 'string', 'max:255'],
            'direction' => ['required', 'in:in,out,forward'],
            'action' => ['required', 'in:accept,drop'],
            'protocol' => ['required', 'in:tcp,udp,icmp,any'],
            'priority' => ['required', 'integer', 'min:1', 'max:65535'],
        ]);

        $data = [
            'server_id' => $this->server_id,
            'client_id' => $this->client_id ?: null,
            'name' => $this->name,
            'direction' => $this->direction,
            'action' => $this->action,
            'protocol' => $this->protocol,
            'source' => $this->source ?: null,
            'destination' => $this->destination ?: null,
            'port' => $this->port ?: null,
            'priority' => $this->priority,
            'is_active' => $this->is_active,
        ];

        if ($this->editingRuleId) {
            FirewallRule::findOrFail($this->editingRuleId)->update($data);
        } else {
            FirewallRule::create($data);
        }

        $this->modal('rule-form')->close();
        $this->resetForm();
    }

    public function confirmDelete(int $ruleId): void
    {
        $this->deletingRuleId = $ruleId;
        $this->modal('confirm-delete-rule')->show();
    }

    public function deleteRule(): void
    {
        FirewallRule::findOrFail($this->deletingRuleId)->delete();
        $this->deletingRuleId = null;
        $this->modal('confirm-delete-rule')->close();
    }

    public function syncFirewall(WireGuardManager $manager): void
    {
        $this->syncSuccess = false;
        $this->syncError = false;

        $server = Server::findOrFail($this->filterServer);

        try {
            $driver = $manager->forServer($server);
            (new FirewallManager($driver))->applyForServer($server);

            $this->syncSuccess = true;
            $this->syncMessage = "Firewall rules applied to {$server->name}.";
        } catch (\Throwable $e) {
            $this->syncError = true;
            $this->syncMessage = $e->getMessage();
        }
    }

    private function resetForm(): void
    {
        $this->server_id = null;
        $this->client_id = null;
        $this->name = '';
        $this->direction = 'forward';
        $this->action = 'drop';
        $this->protocol = 'any';
        $this->source = '';
        $this->destination = '';
        $this->port = '';
        $this->priority = 100;
        $this->is_active = true;
    }

    public function getRulesProperty()
    {
        return FirewallRule::query()
            ->with(['server', 'client'])
            ->when($this->filterServer, fn ($q) => $q->where('server_id', $this->filterServer))
            ->orderBy('server_id')
            ->orderBy('priority')
            ->get();
    }

    public function getServersProperty()
    {
        return Server::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function getClientsForServerProperty()
    {
        if (! $this->server_id) {
            return collect();
        }

        return Client::query()->where('server_id', $this->server_id)->orderBy('name')->get();
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
        <div class="flex items-center justify-between gap-4">
            <flux:heading size="xl">Firewall Rules</flux:heading>
            <div class="flex items-center gap-3">
                <flux:select wire:model.live="filterServer" size="sm" placeholder="All servers">
                    <flux:select.option value="">All servers</flux:select.option>
                    @foreach($this->servers as $server)
                        <flux:select.option value="{{ $server->id }}">{{ $server->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                @if($filterServer)
                    <flux:button wire:click="syncFirewall" wire:loading.attr="disabled" variant="filled" icon="arrow-path">
                        <span wire:loading.remove wire:target="syncFirewall">Sync Firewall</span>
                        <span wire:loading wire:target="syncFirewall">Syncing…</span>
                    </flux:button>
                @endif
                <flux:button wire:click="openCreate" variant="primary" icon="plus">
                    Add Rule
                </flux:button>
            </div>
        </div>

        @if($syncSuccess)
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.heading>Applied</flux:callout.heading>
                <flux:callout.text>{{ $syncMessage }}</flux:callout.text>
            </flux:callout>
        @endif

        @if($syncError)
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.heading>Sync Failed</flux:callout.heading>
                <flux:callout.text>{{ $syncMessage }}</flux:callout.text>
            </flux:callout>
        @endif

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Server</flux:table.column>
                <flux:table.column>Client</flux:table.column>
                <flux:table.column>Direction</flux:table.column>
                <flux:table.column>Action</flux:table.column>
                <flux:table.column>Match</flux:table.column>
                <flux:table.column>Priority</flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse($this->rules as $rule)
                    <flux:table.row wire:key="{{ $rule->id }}">
                        <flux:table.cell class="font-medium">{{ $rule->name }}</flux:table.cell>
                        <flux:table.cell class="text-sm text-zinc-500">{{ $rule->server->name }}</flux:table.cell>
                        <flux:table.cell class="text-sm text-zinc-500">{{ $rule->client?->name ?? 'All clients' }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge color="zinc" size="sm">{{ strtoupper($rule->direction) }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge color="{{ $rule->action === 'accept' ? 'green' : 'red' }}" size="sm">
                                {{ strtoupper($rule->action) }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="text-xs font-mono text-zinc-500">
                            {{ implode(' ', array_filter([
                                $rule->protocol !== 'any' ? $rule->protocol : null,
                                $rule->source ? "src:{$rule->source}" : null,
                                $rule->destination ? "dst:{$rule->destination}" : null,
                                $rule->port ? "port:{$rule->port}" : null,
                            ])) ?: 'any' }}
                        </flux:table.cell>
                        <flux:table.cell class="text-sm text-zinc-500">{{ $rule->priority }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-1">
                                <div class="size-2 rounded-full {{ $rule->is_active ? 'bg-green-500' : 'bg-zinc-400' }}"></div>
                                <flux:text class="text-xs">{{ $rule->is_active ? 'Active' : 'Disabled' }}</flux:text>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-2">
                                <flux:button wire:click="openEdit({{ $rule->id }})" size="sm" variant="ghost">Edit</flux:button>
                                <flux:button
                                    wire:click="confirmDelete({{ $rule->id }})"
                                    size="sm"
                                    variant="ghost"
                                    class="text-red-500"
                                >Delete</flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="9" class="py-12 text-center text-zinc-400">
                            No firewall rules configured yet.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        {{-- Create/Edit Modal --}}
        <flux:modal name="rule-form">
            <div class="p-6 space-y-4">
                <flux:heading size="lg">{{ $editingRuleId ? 'Edit Rule' : 'Add Rule' }}</flux:heading>

                <form wire:submit="save" class="space-y-4">
                    <flux:field>
                        <flux:label>Name</flux:label>
                        <flux:input wire:model="name" required placeholder="Block peer-to-peer" />
                        <flux:error name="name" />
                    </flux:field>

                    <div class="grid grid-cols-2 gap-4">
                        <flux:field>
                            <flux:label>Server</flux:label>
                            <flux:select wire:model.live="server_id">
                                <flux:select.option value="">Select server</flux:select.option>
                                @foreach($this->servers as $server)
                                    <flux:select.option value="{{ $server->id }}">{{ $server->name }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="server_id" />
                        </flux:field>

                        <flux:field>
                            <flux:label>Client <flux:badge size="sm" color="zinc">Optional</flux:badge></flux:label>
                            <flux:select wire:model="client_id">
                                <flux:select.option value="">All clients</flux:select.option>
                                @foreach($this->clientsForServer as $client)
                                    <flux:select.option value="{{ $client->id }}">{{ $client->name }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </flux:field>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <flux:field>
                            <flux:label>Direction</flux:label>
                            <flux:select wire:model="direction">
                                <flux:select.option value="in">IN</flux:select.option>
                                <flux:select.option value="out">OUT</flux:select.option>
                                <flux:select.option value="forward">FORWARD</flux:select.option>
                            </flux:select>
                        </flux:field>
                        <flux:field>
                            <flux:label>Action</flux:label>
                            <flux:select wire:model="action">
                                <flux:select.option value="accept">ACCEPT</flux:select.option>
                                <flux:select.option value="drop">DROP</flux:select.option>
                            </flux:select>
                        </flux:field>
                        <flux:field>
                            <flux:label>Protocol</flux:label>
                            <flux:select wire:model="protocol">
                                <flux:select.option value="any">Any</flux:select.option>
                                <flux:select.option value="tcp">TCP</flux:select.option>
                                <flux:select.option value="udp">UDP</flux:select.option>
                                <flux:select.option value="icmp">ICMP</flux:select.option>
                            </flux:select>
                        </flux:field>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <flux:field>
                            <flux:label>Source <flux:badge size="sm" color="zinc">Optional</flux:badge></flux:label>
                            <flux:input wire:model="source" placeholder="10.8.0.0/24" class="font-mono text-sm" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Destination <flux:badge size="sm" color="zinc">Optional</flux:badge></flux:label>
                            <flux:input wire:model="destination" placeholder="10.8.0.0/24" class="font-mono text-sm" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Port <flux:badge size="sm" color="zinc">Optional</flux:badge></flux:label>
                            <flux:input wire:model="port" placeholder="80 or 80-443" class="font-mono text-sm" />
                        </flux:field>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <flux:field>
                            <flux:label>Priority</flux:label>
                            <flux:input wire:model="priority" type="number" min="1" max="65535" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Status</flux:label>
                            <flux:select wire:model="is_active">
                                <flux:select.option value="1">Active</flux:select.option>
                                <flux:select.option value="0">Disabled</flux:select.option>
                            </flux:select>
                        </flux:field>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <flux:modal.close>
                            <flux:button type="button" variant="ghost">Cancel</flux:button>
                        </flux:modal.close>
                        <flux:button type="submit" variant="primary">{{ $editingRuleId ? 'Update' : 'Add Rule' }}</flux:button>
                    </div>
                </form>
            </div>
        </flux:modal>

        {{-- Delete confirmation --}}
        <flux:modal name="confirm-delete-rule">
            <div class="space-y-4 p-6">
                <flux:heading size="lg">Delete Rule</flux:heading>
                <flux:text>Are you sure you want to delete this firewall rule?</flux:text>
                <div class="flex gap-3 justify-end">
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancel</flux:button>
                    </flux:modal.close>
                    <flux:button wire:click="deleteRule" variant="danger">Delete</flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
</div>
