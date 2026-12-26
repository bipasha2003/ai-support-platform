<?php

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Exceptions\MissingOrganization;
use App\Modules\Tenancy\Models\Organization;
use Closure;
use Illuminate\Support\Facades\Context;

/**
 * The company that the current request or job works for.
 *
 * The ID is kept in Laravel's Context, which is copied into queued jobs
 * and restored before they run. It also appears in every log entry.
 */
class CurrentOrganization
{
    private const string KEY = 'organization_id';

    public function set(Organization $organization): void
    {
        Context::add(self::KEY, $organization->id);
    }

    public function clear(): void
    {
        Context::forget(self::KEY);
    }

    public function isSet(): bool
    {
        return Context::has(self::KEY);
    }

    public function id(): int
    {
        $id = Context::get(self::KEY);

        return is_int($id) ? $id : throw new MissingOrganization;
    }

    public function get(): Organization
    {
        return Organization::query()->findOrFail($this->id());
    }

    /**
     * Run a callback for one company, then restore the previous one.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function runFor(Organization $organization, Closure $callback): mixed
    {
        $previous = Context::get(self::KEY);

        $this->set($organization);

        try {
            return $callback();
        } finally {
            $previous === null ? $this->clear() : Context::add(self::KEY, $previous);
        }
    }
}
