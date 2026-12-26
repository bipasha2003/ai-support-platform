<?php

// Tenancy is the base that every other module builds on, so it may not depend on them.
arch('tenancy does not depend on other modules')
    ->expect('App\Modules\Tenancy')
    ->not->toUse('App\Modules\Tickets');
