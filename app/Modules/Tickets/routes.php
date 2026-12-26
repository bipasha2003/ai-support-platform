<?php

use App\Modules\Tenancy\Http\Middleware\SetCurrentOrganization;
use App\Modules\Tickets\Http\Controllers\CustomerSessionController;
use App\Modules\Tickets\Http\Controllers\PortalBroadcastController;
use App\Modules\Tickets\Http\Middleware\RequireCustomer;
use App\Modules\Tickets\Http\Middleware\SetPortalOrganization;
use Illuminate\Support\Facades\Route;

// Staff
Route::prefix('o/{organization}/tickets')
    ->middleware(['auth', 'verified', SetCurrentOrganization::class])
    ->group(function () {
        Route::livewire('/', 'pages::tickets.inbox')->name('tickets.index');
        Route::livewire('{number}', 'pages::tickets.show')->where('number', '[1-9][0-9]{0,8}')->name('tickets.show');
    });

// Customers
Route::prefix('help/{organization}')
    ->name('portal.')
    ->middleware(SetPortalOrganization::class)
    ->group(function () {
        Route::livewire('sign-in', 'pages::portal.sign-in')->name('sign-in');

        Route::middleware(['signed', 'throttle:20,1'])->group(function () {
            Route::get('sign-in/confirm', [CustomerSessionController::class, 'create'])->name('sign-in.confirm');
            Route::post('sign-in/confirm', [CustomerSessionController::class, 'store'])->name('sign-in.store');
        });

        Route::middleware(RequireCustomer::class)->group(function () {
            Route::livewire('/', 'pages::portal.tickets')->name('tickets.index');
            Route::livewire('tickets/new', 'pages::portal.new-ticket')->name('tickets.create');
            Route::livewire('tickets/{number}', 'pages::portal.ticket')->where('number', '[1-9][0-9]{0,8}')->name('tickets.show');
            Route::post('broadcasting/auth', PortalBroadcastController::class)->name('broadcasting.auth');
            Route::post('sign-out', [CustomerSessionController::class, 'destroy'])->name('sign-out');
        });
    });
