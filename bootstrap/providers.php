<?php

use App\Modules\Tenancy\Providers\TenancyServiceProvider;
use App\Modules\Tickets\Providers\TicketsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    TenancyServiceProvider::class,
    TicketsServiceProvider::class,
];
