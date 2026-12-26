<?php

use App\Modules\Tenancy\Http\Controllers\HomeController;
use App\Modules\Tenancy\Http\Controllers\InvitationController;
use App\Modules\Tenancy\Http\Middleware\SetCurrentOrganization;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', HomeController::class)->name('dashboard');
    Route::livewire('companies/create', 'pages::tenancy.create-organization')->name('organizations.create');

    Route::prefix('o/{organization}')->middleware(SetCurrentOrganization::class)->group(function () {
        Route::livewire('/', 'pages::tenancy.overview')->name('organizations.show');
        Route::livewire('team', 'pages::tenancy.team')->name('team.index');
    });
});

Route::middleware('throttle:30,1')->group(function () {
    Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('invitations/{token}', [InvitationController::class, 'store'])->middleware('auth')->name('invitations.accept');
});
