<?php

use App\Http\Controllers\ClientProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    // Servers
    Route::livewire('servers', 'pages::servers.index')->name('servers.index');
    Route::livewire('servers/create', 'pages::servers.create')->name('servers.create');
    Route::livewire('servers/{server}', 'pages::servers.show')->name('servers.show');

    // Clients
    Route::livewire('clients', 'pages::clients.index')->name('clients.index');
    Route::livewire('clients/create', 'pages::clients.create')->name('clients.create');
    Route::livewire('clients/{client}', 'pages::clients.show')->name('clients.show');

    // Firewall Rules
    Route::livewire('firewall-rules', 'pages::firewall-rules.index')->name('firewall-rules.index');

    // Profile downloads
    Route::get('clients/{client}/profile', [ClientProfileController::class, 'download'])->name('clients.profile');
    Route::get('clients/{client}/qr', [ClientProfileController::class, 'qr'])->name('clients.qr');
});

require __DIR__.'/settings.php';
