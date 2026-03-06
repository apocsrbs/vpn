<?php

use App\Models\Server;
use App\Services\WireGuard\WireGuardManager;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Add Server')] class extends Component {
    public string $name = '';
    public string $type = 'local';
    public string $host = '';
    public int $ssh_port = 22;
    public string $ssh_user = 'root';
    public string $ssh_private_key = '';
    public string $wg_interface = 'wg0';
    public int $listen_port = 51820;
    public string $public_key = '';
    public string $private_key = '';
    public string $subnet = '10.8.0.0/24';
    public string $endpoint = '';
    public string $dns = '1.1.1.1';
    public bool $is_active = true;

    public function generateKeys(WireGuardManager $manager): void
    {
        $server = new Server(['type' => $this->type]);
        $driver = $manager->forServer($server);

        $this->private_key = $driver->generatePrivateKey();
        $this->public_key = $driver->derivePublicKey($this->private_key);
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:local,remote'],
            'host' => ['required_if:type,remote'],
            'wg_interface' => ['required', 'string', 'regex:/^[a-zA-Z0-9_]+$/'],
            'listen_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'public_key' => ['required', 'string'],
            'private_key' => ['required', 'string'],
            'subnet' => ['required', 'string'],
            'endpoint' => ['required', 'string'],
            'dns' => ['required', 'string'],
        ]);

        $server = Server::create([
            'name' => $this->name,
            'type' => $this->type,
            'host' => $this->type === 'remote' ? $this->host : null,
            'ssh_port' => $this->type === 'remote' ? $this->ssh_port : null,
            'ssh_user' => $this->type === 'remote' ? $this->ssh_user : null,
            'ssh_private_key' => $this->type === 'remote' ? $this->ssh_private_key : null,
            'wg_interface' => $this->wg_interface,
            'listen_port' => $this->listen_port,
            'public_key' => $this->public_key,
            'private_key' => $this->private_key,
            'subnet' => $this->subnet,
            'endpoint' => $this->endpoint,
            'dns' => $this->dns,
            'is_active' => $this->is_active,
        ]);

        $this->redirect(route('servers.show', $server), navigate: true);
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
        <div class="flex items-center gap-3">
            <flux:button href="{{ route('servers.index') }}" variant="ghost" icon="arrow-left" wire:navigate />
            <flux:heading size="xl">Add Server</flux:heading>
        </div>

        <form wire:submit="save" class="max-w-2xl space-y-6">
            <flux:card>
                <flux:heading size="sm" class="mb-4">Server Details</flux:heading>

                <div class="space-y-4">
                    <flux:field>
                        <flux:label>Name</flux:label>
                        <flux:input wire:model="name" placeholder="Production VPN" required />
                        <flux:error name="name" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Type</flux:label>
                        <flux:select wire:model.live="type">
                            <flux:select.option value="local">Local (this server)</flux:select.option>
                            <flux:select.option value="remote">Remote (via SSH)</flux:select.option>
                        </flux:select>
                    </flux:field>

                    @if($type === 'remote')
                        <flux:field>
                            <flux:label>Host (IP or hostname)</flux:label>
                            <flux:input wire:model="host" placeholder="203.0.113.1" />
                            <flux:error name="host" />
                        </flux:field>
                        <div class="grid grid-cols-2 gap-4">
                            <flux:field>
                                <flux:label>SSH Port</flux:label>
                                <flux:input wire:model="ssh_port" type="number" />
                            </flux:field>
                            <flux:field>
                                <flux:label>SSH User</flux:label>
                                <flux:input wire:model="ssh_user" />
                            </flux:field>
                        </div>
                        <flux:field>
                            <flux:label>SSH Private Key</flux:label>
                            <flux:textarea wire:model="ssh_private_key" placeholder="-----BEGIN OPENSSH PRIVATE KEY-----" rows="5" class="font-mono text-sm" />
                        </flux:field>
                    @endif

                    <flux:field>
                        <flux:label>Public Endpoint</flux:label>
                        <flux:input wire:model="endpoint" placeholder="203.0.113.1:51820" />
                        <flux:description>The public IP:port clients will connect to.</flux:description>
                        <flux:error name="endpoint" />
                    </flux:field>

                    <div class="grid grid-cols-2 gap-4">
                        <flux:field>
                            <flux:label>WireGuard Interface</flux:label>
                            <flux:input wire:model="wg_interface" placeholder="wg0" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Listen Port</flux:label>
                            <flux:input wire:model="listen_port" type="number" />
                        </flux:field>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <flux:field>
                            <flux:label>VPN Subnet</flux:label>
                            <flux:input wire:model="subnet" placeholder="10.8.0.0/24" />
                        </flux:field>
                        <flux:field>
                            <flux:label>DNS</flux:label>
                            <flux:input wire:model="dns" placeholder="1.1.1.1" />
                        </flux:field>
                    </div>
                </div>
            </flux:card>

            <flux:card>
                <div class="mb-4 flex items-center justify-between">
                    <flux:heading size="sm">WireGuard Keys</flux:heading>
                    <flux:button type="button" wire:click="generateKeys" size="sm" variant="ghost" icon="key">
                        Generate Keys
                    </flux:button>
                </div>
                <div class="space-y-4">
                    <flux:field>
                        <flux:label>Private Key</flux:label>
                        <flux:input wire:model="private_key" class="font-mono text-sm" placeholder="Paste or generate a WireGuard private key" />
                        <flux:error name="private_key" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Public Key</flux:label>
                        <flux:input wire:model="public_key" class="font-mono text-sm" placeholder="Derived from private key" />
                        <flux:error name="public_key" />
                    </flux:field>
                </div>
            </flux:card>

            <div class="flex items-center justify-end gap-3">
                <flux:button href="{{ route('servers.index') }}" variant="ghost" wire:navigate>Cancel</flux:button>
                <flux:button type="submit" variant="primary">Add Server</flux:button>
            </div>
        </form>
    </div>
</div>
