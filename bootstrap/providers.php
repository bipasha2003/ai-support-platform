<?php

use App\Modules\Assist\Providers\AssistServiceProvider;
use App\Modules\Integrations\Providers\IntegrationsServiceProvider;
use App\Modules\Knowledge\Providers\KnowledgeServiceProvider;
use App\Modules\Tenancy\Providers\TenancyServiceProvider;
use App\Modules\Tickets\Providers\TicketsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    TenancyServiceProvider::class,
    TicketsServiceProvider::class,
    KnowledgeServiceProvider::class,
    AssistServiceProvider::class,
    IntegrationsServiceProvider::class,
];
