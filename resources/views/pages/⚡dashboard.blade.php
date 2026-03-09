<?php

use App\Models\Client;
use App\Models\ClientStat;
use App\Models\Server;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    public function getStatsProperty(): array
    {
        $totalClients = Client::query()->count();
        $onlineClients = Client::query()
            ->whereNotNull('last_handshake_at')
            ->where('last_handshake_at', '>=', now()->subMinutes(3))
            ->count();

        $totalServers = Server::query()->where('is_active', true)->count();

        $bytesToday = ClientStat::query()
            ->where('recorded_at', '>=', now()->startOfDay())
            ->selectRaw('SUM(bytes_sent) + SUM(bytes_received) as total')
            ->value('total') ?? 0;

        return [
            'total_clients' => $totalClients,
            'online_clients' => $onlineClients,
            'total_servers' => $totalServers,
            'bytes_today' => $bytesToday,
        ];
    }

    public function getBandwidthChartDataProperty(): array
    {
        $byClient = ClientStat::query()
            ->where('recorded_at', '>=', now()->subHour())
            ->orderBy('client_id')
            ->orderBy('recorded_at')
            ->get()
            ->groupBy('client_id');

        $throughputByMinute = [];

        foreach ($byClient as $clientStats) {
            for ($i = 1; $i < $clientStats->count(); $i++) {
                $current = $clientStats[$i];
                $previous = $clientStats[$i - 1];
                $seconds = max(1, $current->recorded_at->diffInSeconds($previous->recorded_at));
                $label = $current->recorded_at->format('H:i');

                $throughputByMinute[$label]['sent'] = ($throughputByMinute[$label]['sent'] ?? 0)
                    + max(0, $current->bytes_sent - $previous->bytes_sent) / $seconds;
                $throughputByMinute[$label]['received'] = ($throughputByMinute[$label]['received'] ?? 0)
                    + max(0, $current->bytes_received - $previous->bytes_received) / $seconds;
            }
        }

        ksort($throughputByMinute);

        return [
            'labels' => array_keys($throughputByMinute),
            'sent' => array_values(array_map(fn ($v) => round($v['sent'], 2), $throughputByMinute)),
            'received' => array_values(array_map(fn ($v) => round($v['received'], 2), $throughputByMinute)),
        ];
    }

    public function getServersProperty()
    {
        return Server::query()
            ->withCount('clients')
            ->where('is_active', true)
            ->get();
    }

    public function getRecentClientsProperty()
    {
        return Client::query()
            ->with('server')
            ->whereNotNull('last_handshake_at')
            ->orderByDesc('last_handshake_at')
            ->limit(10)
            ->get();
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6" wire:poll.60s>

        {{-- Stats Cards --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card-elevated rounded-xl border border-zinc-200 bg-white p-5 transition-all dark:border-zinc-700/80 dark:bg-zinc-900/80 dark:bg-gradient-to-br dark:from-zinc-900/90 dark:to-zinc-900/50">
                <flux:text class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Online Clients</flux:text>
                <div class="mt-1 flex items-end gap-2">
                    <span class="text-3xl font-bold tracking-tight text-brand-600 dark:text-brand-400">{{ $this->stats['online_clients'] }}</span>
                    <span class="mb-0.5 text-sm text-zinc-400">/ {{ $this->stats['total_clients'] }}</span>
                </div>
            </div>
            <div class="card-elevated rounded-xl border border-zinc-200 bg-white p-5 transition-all dark:border-zinc-700/80 dark:bg-zinc-900/80 dark:bg-gradient-to-br dark:from-zinc-900/90 dark:to-zinc-900/50">
                <flux:text class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Active Servers</flux:text>
                <div class="mt-1 text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $this->stats['total_servers'] }}</div>
            </div>
            <div class="card-elevated rounded-xl border border-zinc-200 bg-white p-5 transition-all dark:border-zinc-700/80 dark:bg-zinc-900/80 dark:bg-gradient-to-br dark:from-zinc-900/90 dark:to-zinc-900/50">
                <flux:text class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Data Today</flux:text>
                <div class="mt-1 text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">
                    {{ number_format($this->stats['bytes_today'] / 1024 / 1024, 1) }} MB
                </div>
            </div>
            <div class="card-elevated rounded-xl border border-zinc-200 bg-white p-5 transition-all dark:border-zinc-700/80 dark:bg-zinc-900/80 dark:bg-gradient-to-br dark:from-zinc-900/90 dark:to-zinc-900/50">
                <flux:text class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Total Clients</flux:text>
                <div class="mt-1 text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $this->stats['total_clients'] }}</div>
            </div>
        </div>

        {{-- Throughput Chart --}}
        <div class="card-elevated rounded-xl border border-zinc-200 bg-white p-5 transition-all dark:border-zinc-700/80 dark:bg-zinc-900/80 dark:bg-gradient-to-br dark:from-zinc-900/90 dark:to-zinc-900/50">
            <flux:heading size="sm" class="mb-4 text-zinc-800 dark:text-zinc-100">Throughput (last 60 min)</flux:heading>
            <div
                x-data="{
                    chart: null,
                    data: @js($this->bandwidthChartData),
                    init() {
                        this.renderChart();
                        this.$wire.on('bandwidth-updated', (data) => {
                            this.data = data;
                            this.chart.destroy();
                            this.renderChart();
                        });
                    },
                    formatBps(bps) {
                        if (bps >= 1e6) return (bps / 1e6).toFixed(2) + ' Mbps';
                        if (bps >= 1e3) return (bps / 1e3).toFixed(1) + ' Kbps';
                        return bps.toFixed(0) + ' bps';
                    },
                    renderChart() {
                        const canvas = this.$refs.canvas;
                        const existing = Chart.getChart(canvas);
                        if (existing) existing.destroy();
                        const self = this;
                        this.chart = new Chart(canvas, {
                            type: 'line',
                            data: {
                                labels: this.data.labels,
                                datasets: [
                                    { label: 'Upload', data: this.data.sent, borderColor: 'rgb(20,184,166)', backgroundColor: 'rgba(20,184,166,0.15)', fill: true, tension: 0.4, pointRadius: 3 },
                                    { label: 'Download', data: this.data.received, borderColor: 'rgb(52,211,194)', backgroundColor: 'rgba(52,211,194,0.12)', fill: true, tension: 0.4, pointRadius: 3 }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { position: 'top' },
                                    tooltip: {
                                        callbacks: {
                                            label: function(ctx) {
                                                return ctx.dataset.label + ': ' + self.formatBps(ctx.raw);
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: {
                                            callback: function(value) {
                                                return self.formatBps(value);
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    }
                }"
                class="h-64"
            >
                <canvas x-ref="canvas" class="h-full w-full"></canvas>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            {{-- Servers --}}
            <div class="card-elevated rounded-xl border border-zinc-200 bg-white p-5 transition-all dark:border-zinc-700/80 dark:bg-zinc-900/80 dark:bg-gradient-to-br dark:from-zinc-900/90 dark:to-zinc-900/50">
                <div class="mb-4 flex items-center justify-between">
                    <flux:heading size="sm">Servers</flux:heading>
                    <flux:button href="{{ route('servers.index') }}" size="sm" variant="ghost" wire:navigate>View all</flux:button>
                </div>
                <div class="space-y-2">
                    @forelse($this->servers as $server)
                        <div class="flex items-center justify-between rounded-lg px-3 py-2 transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/80">
                            <div class="flex items-center gap-3">
                                <div class="size-2 rounded-full {{ $server->is_active ? 'bg-brand-500' : 'bg-zinc-400' }}"></div>
                                <div>
                                    <flux:text class="font-medium">{{ $server->name }}</flux:text>
                                    <flux:text class="text-xs text-zinc-400">{{ $server->endpoint }}</flux:text>
                                </div>
                            </div>
                            <flux:badge color="zinc" size="sm">{{ $server->clients_count }} clients</flux:badge>
                        </div>
                    @empty
                        <flux:text class="text-zinc-400">No servers configured.</flux:text>
                    @endforelse
                </div>
            </div>

            {{-- Recent Clients --}}
            <div class="card-elevated rounded-xl border border-zinc-200 bg-white p-5 transition-all dark:border-zinc-700/80 dark:bg-zinc-900/80 dark:bg-gradient-to-br dark:from-zinc-900/90 dark:to-zinc-900/50">
                <div class="mb-4 flex items-center justify-between">
                    <flux:heading size="sm">Recent Activity</flux:heading>
                    <flux:button href="{{ route('clients.index') }}" size="sm" variant="ghost" wire:navigate>View all</flux:button>
                </div>
                <div class="space-y-2">
                    @forelse($this->recentClients as $client)
                        <div class="flex items-center justify-between rounded-lg px-3 py-2 transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/80">
                            <div class="flex items-center gap-3">
                                <div class="size-2 rounded-full {{ $client->isOnline() ? 'bg-brand-500' : 'bg-zinc-400' }}"></div>
                                <div>
                                    <flux:text class="font-medium">{{ $client->name }}</flux:text>
                                    <flux:text class="text-xs text-zinc-400">{{ $client->ip_address }} · {{ $client->server->name }}</flux:text>
                                </div>
                            </div>
                            <flux:text class="text-xs text-zinc-400">{{ $client->last_handshake_at?->diffForHumans() }}</flux:text>
                        </div>
                    @empty
                        <flux:text class="text-zinc-400">No recent activity.</flux:text>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
