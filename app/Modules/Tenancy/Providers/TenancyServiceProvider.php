<?php

namespace App\Modules\Tenancy\Providers;

use App\Modules\Tenancy\Http\Middleware\SetCurrentOrganization;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class TenancyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware('web')->group(__DIR__.'/../routes.php');

        // Livewire actions use their own URL. This repeats the membership check
        // on every action, so a removed member cannot keep using an open page.
        Livewire::addPersistentMiddleware([SetCurrentOrganization::class]);
    }
}
