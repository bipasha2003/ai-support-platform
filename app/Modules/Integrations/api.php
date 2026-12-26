<?php

use App\Modules\Integrations\Http\Controllers\TicketController;
use App\Modules\Integrations\Http\Controllers\TicketMessageController;
use App\Modules\Integrations\Http\Middleware\Idempotent;
use App\Modules\Integrations\Http\Middleware\SetApiOrganization;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::middleware(['auth:sanctum', 'throttle:api-token', SetApiOrganization::class])->group(function () {
    Route::middleware(CheckAbilities::class.':tickets:read')->group(function () {
        Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/{number}', [TicketController::class, 'show'])->where('number', '[1-9][0-9]{0,8}')->name('tickets.show');
    });

    Route::middleware([CheckAbilities::class.':tickets:write', Idempotent::class])->group(function () {
        Route::post('tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::patch('tickets/{number}', [TicketController::class, 'update'])->where('number', '[1-9][0-9]{0,8}')->name('tickets.update');
        Route::post('tickets/{number}/messages', [TicketMessageController::class, 'store'])->where('number', '[1-9][0-9]{0,8}')->name('tickets.messages.store');
    });
});
