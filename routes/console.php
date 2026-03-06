<?php

use App\Jobs\CollectServerStats;
use App\Models\Server;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    Server::query()->where('is_active', true)->each(
        fn (Server $server) => CollectServerStats::dispatch($server)
    );
})->everyMinute()->name('collect-server-stats');
