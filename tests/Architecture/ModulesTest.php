<?php

/*
 * Which module may use which: Assist uses Tickets and Knowledge. Everything
 * may use Tenancy. No other arrows are allowed.
 */
arch('tenancy does not depend on other modules')
    ->expect('App\Modules\Tenancy')
    ->not->toUse(['App\Modules\Tickets', 'App\Modules\Knowledge', 'App\Modules\Assist']);

arch('tickets do not depend on articles or AI')
    ->expect('App\Modules\Tickets')
    ->not->toUse(['App\Modules\Knowledge', 'App\Modules\Assist']);

arch('articles do not depend on tickets or AI drafts')
    ->expect('App\Modules\Knowledge')
    ->not->toUse(['App\Modules\Tickets', 'App\Modules\Assist']);

arch('AI drafts only use the public part of articles')
    ->expect('App\Modules\Assist')
    ->not->toUse(['App\Modules\Knowledge\Models', 'App\Modules\Knowledge\Support', 'App\Modules\Knowledge\Jobs', 'App\Modules\Knowledge\Actions']);
