<?php

use App\Models\Client;
use App\Models\ClientStat;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Client')] class extends Component {
    public Client $client;

    public function getBandwidthChartDataProperty(): array
    {
        $stats = ClientStat::query()
            ->where('client_id', $this->client->id)
            ->where('recorded_at', '>=', now()->subHour())
            ->orderBy('recorded_at')
            ->get();

        return [
            'labels' => $stats->map(fn ($s) => $s->recorded_at->format('H:i'))->toArray(),
            'sent' => $stats->pluck('bytes_sent')->map(fn ($v) => round($v / 1024 / 1024, 3))->toArray(),
            'received' => $stats->pluck('bytes_received')->map(fn ($v) => round($v / 1024 / 1024, 3))->toArray(),
        ];
    }

    public function getLatestStatProperty(): ?ClientStat
    {
        return ClientStat::query()
            ->where('client_id', $this->client->id)
            ->latest('recorded_at')
            ->first();
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6" wire:poll.30s>
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button href="{{ route('clients.index') }}" variant="ghost" icon="arrow-left" wire:navigate />
                <div>
                    <div class="flex items-center gap-2">
                        <flux:heading size="xl">{{ $client->name }}</flux:heading>
                        <div class="size-3 rounded-full {{ $client->isOnline() ? 'bg-green-500' : 'bg-zinc-400' }}"></div>
                        <flux:text class="text-sm text-zinc-500">{{ $client->isOnline() ? 'Online' : 'Offline' }}</flux:text>
                    </div>
                    <flux:text class="text-zinc-500">{{ $client->server->name }} · {{ $client->ip_address }}</flux:text>
                </div>
            </div>
            <flux:badge color="{{ $client->firewall_profile->color() }}">{{ $client->firewall_profile->label() }}</flux:badge>
        </div>

        {{-- Stats Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text class="text-sm text-zinc-500">Last Handshake</flux:text>
                <div class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">
                    {{ $client->last_handshake_at?->diffForHumans() ?? 'Never' }}
                </div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text class="text-sm text-zinc-500">Bytes Sent</flux:text>
                <div class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">
                    {{ number_format(($this->latestStat?->bytes_sent ?? 0) / 1024 / 1024, 2) }} MB
                </div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text class="text-sm text-zinc-500">Bytes Received</flux:text>
                <div class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">
                    {{ number_format(($this->latestStat?->bytes_received ?? 0) / 1024 / 1024, 2) }} MB
                </div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text class="text-sm text-zinc-500">Remote Endpoint</flux:text>
                <div class="mt-1 text-sm font-mono text-zinc-900 dark:text-white truncate">
                    {{ $this->latestStat?->remote_endpoint ?? '—' }}
                </div>
            </div>
        </div>

        {{-- Bandwidth Chart --}}
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="sm" class="mb-4">Bandwidth (last 60 min)</flux:heading>
            <div
                x-data="{
                    chart: null,
                    data: @js($this->bandwidthChartData),
                    init() { this.renderChart(); },
                    renderChart() {
                        const canvas = this.$refs.canvas;
                        const existing = Chart.getChart(canvas);
                        if (existing) existing.destroy();
                        this.chart = new Chart(canvas, {
                            type: 'line',
                            data: {
                                labels: this.data.labels,
                                datasets: [
                                    { label: 'Sent (MB)', data: this.data.sent, borderColor: 'rgb(99,102,241)', backgroundColor: 'rgba(99,102,241,0.1)', fill: true, tension: 0.4 },
                                    { label: 'Received (MB)', data: this.data.received, borderColor: 'rgb(34,197,94)', backgroundColor: 'rgba(34,197,94,0.1)', fill: true, tension: 0.4 }
                                ]
                            },
                            options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
                        });
                    }
                }"
                class="h-56"
            >
                <canvas x-ref="canvas" class="h-full w-full"></canvas>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            {{-- Profile Download --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900 space-y-4">
                <flux:heading size="sm">Profile</flux:heading>

                <div class="flex items-center gap-3">
                    <flux:button
                        href="{{ route('clients.profile', $client) }}"
                        variant="primary"
                        icon="arrow-down-tray"
                        target="_blank"
                    >
                        Download .conf
                    </flux:button>
                    <flux:text class="text-sm text-zinc-400">WireGuard config file</flux:text>
                </div>

                {{-- QR Code --}}
                <div>
                    <flux:text class="text-sm text-zinc-500 mb-2">QR Code for mobile</flux:text>
                    <img
                        src="{{ route('clients.qr', $client) }}"
                        alt="WireGuard QR Code"
                        class="w-40 h-40 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white p-2"
                    />
                </div>
            </div>

            {{-- Setup Instructions --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900 space-y-3">
                <flux:heading size="sm">Setup Instructions</flux:heading>

                <div class="space-y-3 text-sm">
                    <div>
                        <flux:text class="font-medium text-zinc-700 dark:text-zinc-300">1. Install WireGuard</flux:text>
                        <div class="mt-1 space-y-1 text-zinc-500">
                            <div><span class="font-mono text-xs bg-zinc-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded">Linux:</span> sudo apt install wireguard</div>
                            <div><span class="font-mono text-xs bg-zinc-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded">macOS:</span> brew install wireguard-tools</div>
                            <div><span class="font-mono text-xs bg-zinc-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded">Windows:</span> wireguard.com/install</div>
                        </div>
                    </div>
                    <div>
                        <flux:text class="font-medium text-zinc-700 dark:text-zinc-300">2. Import profile</flux:text>
                        <div class="mt-1 text-zinc-500">
                            Download and import the .conf file, or scan the QR code with the WireGuard mobile app.
                        </div>
                    </div>
                    <div>
                        <flux:text class="font-medium text-zinc-700 dark:text-zinc-300">3. Connect</flux:text>
                        <div class="mt-1 font-mono text-xs text-zinc-500">
                            sudo wg-quick up wg0
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Client Details --}}
        <flux:card>
            <div class="p-4 space-y-3">
                <flux:heading size="sm">Details</flux:heading>
                <div class="grid grid-cols-2 gap-2 text-sm">
                    <flux:text class="text-zinc-500">Server</flux:text>
                    <a href="{{ route('servers.show', $client->server) }}" wire:navigate class="hover:underline">{{ $client->server->name }}</a>
                    <flux:text class="text-zinc-500">IP Address</flux:text>
                    <flux:text class="font-mono">{{ $client->ip_address }}</flux:text>
                    <flux:text class="text-zinc-500">DNS</flux:text>
                    <flux:text class="font-mono">{{ $client->dns ?? $client->server->dns }}</flux:text>
                    <flux:text class="text-zinc-500">Public Key</flux:text>
                    <flux:text class="font-mono text-xs break-all">{{ $client->public_key }}</flux:text>
                    @if($client->notes)
                        <flux:text class="text-zinc-500">Notes</flux:text>
                        <flux:text>{{ $client->notes }}</flux:text>
                    @endif
                </div>
            </div>
        </flux:card>
    </div>
</div>
