<?php

use Illuminate\Support\Facades\DB;

test('the test database can use pgvector', function () {
    expect(DB::getDriverName())->toBe('pgsql')
        ->and(DB::table('pg_available_extensions')->where('name', 'vector')->exists())->toBeTrue();
});
