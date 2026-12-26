<?php

namespace App\Modules\Tickets\Providers;

use App\Modules\Tickets\Http\Middleware\RequireCustomer;
use App\Modules\Tickets\Http\Middleware\SetPortalOrganization;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class TicketsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware('web')->group(__DIR__.'/../routes.php');

        Broadcast::routes(['middleware' => ['web', 'auth', 'verified']]);

        require __DIR__.'/../channels.php';

        // Repeat these checks on every Livewire action, not only on page load.
        Livewire::addPersistentMiddleware([SetPortalOrganization::class, RequireCustomer::class]);
    }
}
