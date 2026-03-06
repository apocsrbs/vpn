<?php

use App\Enums\FirewallProfileEnum;
use App\Models\Client;
use App\Models\Server;
use App\Services\WireGuard\WireGuardManager;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Add Client')] class extends Component {
    public ?int $server_id = null;
    public string $name = '';
    public string $firewall_profile = 'isolated';
    public string $dns = '';
    public string $notes = '';
    public bool $is_active = true;

    public function mount(): void
    {
        $this->server_id = Server::query()->where('is_active', true)->value('id');
    }

    public function getServersProperty()
    {
        return Server::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function save(WireGuardManager $manager): void
    {
        $this->validate([
            'server_id' => ['required', 'exists:servers,id'],
            'name' => ['required', 'string', 'max:255'],
            'firewall_profile' => ['required', 'in:isolated,full_access,management'],
        ]);

        $server = Server::findOrFail($this->server_id);
        $driver = $manager->forServer($server);

        $privateKey = $driver->generatePrivateKey();
        $publicKey = $driver->derivePublicKey($privateKey);
        $presharedKey = $driver->generatePresharedKey();
        $ipAddress = $server->nextAvailableIp();

        if (! $ipAddress) {
            $this->addError('server_id', 'No available IP addresses in the server subnet.');
            return;
        }

        $client = Client::create([
            'server_id' => $this->server_id,
            'name' => $this->name,
            'public_key' => $publicKey,
            'private_key' => $privateKey,
            'preshared_key' => $presharedKey,
            'ip_address' => $ipAddress,
            'dns' => $this->dns ?: null,
            'firewall_profile' => $this->firewall_profile,
            'notes' => $this->notes ?: null,
            'is_active' => $this->is_active,
        ]);

        $this->redirect(route('clients.show', $client), navigate: true);
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
        <div class="flex items-center gap-3">
            <flux:button href="{{ route('clients.index') }}" variant="ghost" icon="arrow-left" wire:navigate />
            <flux:heading size="xl">Add Client</flux:heading>
        </div>

        <form wire:submit="save" class="max-w-2xl space-y-6">
            <flux:card>
                <flux:heading size="sm" class="mb-4">Client Details</flux:heading>
                <div class="space-y-4">
                    <flux:field>
                        <flux:label>Server</flux:label>
                        <flux:select wire:model="server_id" required>
                            @foreach($this->servers as $server)
                                <flux:select.option value="{{ $server->id }}">
                                    {{ $server->name }} ({{ $server->subnet }})
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="server_id" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Name</flux:label>
                        <flux:input wire:model="name" placeholder="John's Laptop" required />
                        <flux:error name="name" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Firewall Profile</flux:label>
                        <flux:select wire:model="firewall_profile">
                            @foreach(FirewallProfileEnum::cases() as $profile)
                                <flux:select.option value="{{ $profile->value }}">
                                    {{ $profile->label() }} — {{ $profile->description() }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="firewall_profile" />
                    </flux:field>

                    <flux:field>
                        <flux:label>DNS Override <flux:badge size="sm" color="zinc">Optional</flux:badge></flux:label>
                        <flux:input wire:model="dns" placeholder="Leave blank to use server default" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Notes <flux:badge size="sm" color="zinc">Optional</flux:badge></flux:label>
                        <flux:textarea wire:model="notes" placeholder="Device info, owner, etc." rows="3" />
                    </flux:field>
                </div>
            </flux:card>

            <flux:callout variant="info" icon="information-circle">
                <flux:callout.text>
                    WireGuard keys will be automatically generated. The next available IP in the server's subnet will be assigned.
                </flux:callout.text>
            </flux:callout>

            <div class="flex items-center justify-end gap-3">
                <flux:button href="{{ route('clients.index') }}" variant="ghost" wire:navigate>Cancel</flux:button>
                <flux:button type="submit" variant="primary">Add Client</flux:button>
            </div>
        </form>
    </div>
</div>
