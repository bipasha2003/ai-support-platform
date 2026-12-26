<?php

use App\Modules\Tenancy\Http\Middleware\SetCurrentOrganization;
use Illuminate\Support\Facades\Route;

Route::livewire('o/{organization}/integrations', 'pages::integrations.index')
    ->middleware(['auth', 'verified', SetCurrentOrganization::class])
    ->name('integrations.index');
